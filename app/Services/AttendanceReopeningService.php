<?php

namespace App\Services;

use App\Constants\ActivityModules;
use App\Models\AttendanceReopening;
use App\Models\ScheduleSlot;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class AttendanceReopeningService
{
    public function paginate(User $admin, bool $history): LengthAwarePaginator
    {
        return AttendanceReopening::query()
            ->where('university_id', $admin->university_id)
            ->where('status', $history ? '!=' : '=', AttendanceReopening::PENDING)
            ->with(['slot.clinic', 'slot.period', 'requester.person', 'reviewer.person'])
            ->latest('id')
            ->paginate(10);
    }

    public function request(ScheduleSlot $slot, User $professor, array $data): void
    {
        DB::transaction(function () use ($slot, $professor, $data) {
            $slot = ScheduleSlot::query()->lockForUpdate()->findOrFail($slot->id);
            Gate::forUser($professor)->authorize('requestAttendanceReopening', $slot);

            $latest = $slot->attendanceReopenings()->where('requested_by', $professor->id)->latest('id')->first();

            if (in_array($latest?->displayStatus(), [AttendanceReopening::PENDING, AttendanceReopening::APPROVED], true)) {
                throw ValidationException::withMessages([
                    'reason' => 'Já existe uma solicitação pendente ou uma reabertura válida para esta sessão.',
                ]);
            }

            $reopening = $slot->attendanceReopenings()->create([
                'university_id' => $slot->university_id,
                'requested_by' => $professor->id,
                'reason' => $data['reason'],
                'details' => $data['details'] ?? null,
            ]);

            ActivityLogService::created(ActivityModules::ENROLLMENTS, 'Solicitou a reabertura da chamada.', $reopening);
        });
    }

    public function review(AttendanceReopening $reopening, User $admin, string $decision): void
    {
        DB::transaction(function () use ($reopening, $admin, $decision) {
            $slot = ScheduleSlot::withTrashed()->lockForUpdate()->findOrFail($reopening->schedule_slot_id);
            $reopening = $slot->attendanceReopenings()->lockForUpdate()->findOrFail($reopening->id);

            if ($reopening->status !== AttendanceReopening::PENDING) {
                abort(409, 'Esta solicitação já foi analisada.');
            }

            $approved = $decision === AttendanceReopening::APPROVED;
            $requester = $reopening->requester;

            if ($approved && ($slot->trashed() || ! $requester || $requester->trashed()
                || ! $requester->can('attendance.update') || ! $requester->can('requestAttendanceReopening', $slot))) {
                throw ValidationException::withMessages([
                    'decision' => 'A sessão ou o professor responsável já não está disponível para reabertura.',
                ]);
            }

            $reviewedAt = now()->toImmutable();
            $reopening->forceFill([
                'status' => $decision,
                'reviewed_by' => $admin->id,
                'reviewed_at' => $reviewedAt,
                'expires_at' => $approved ? $reviewedAt->addHours(24) : null,
            ]);

            $changes = ActivityLogService::getChanges($reopening, null, ['reviewed_by']);
            $reopening->save();

            ActivityLogService::updated(
                ActivityModules::ENROLLMENTS,
                $approved ? 'Aprovou a reabertura da chamada por 24 horas.' : 'Recusou a reabertura da chamada.',
                $reopening,
                $changes,
            );
        });
    }
}
