<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProfessorDashboardService
{
    public function professor(User $user): array
    {
        $todaySlots = $this->professorSlotsQuery($user)
            ->whereDate('date', today())
            ->with([
                'clinic:id,name',
                'clinic.specialties',
                'period:id,academic_year,semester,calendar_year',
                'enrollments.student.person:id,name',
            ])
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();

        $sessions = $todaySlots
            ->map(fn (ScheduleSlot $slot) => $this->mapTodaySession($slot, $user))
            ->values();

        return [
            'summary' => [
                'clinics_today' => $sessions->count(),
                'appointments_today' => $sessions->sum('appointments_count'),
            ],
            'can_open_attendance' => $user->can('attendance.view'),
            'today_sessions' => $sessions,
        ];
    }

    private function professorSlotsQuery(User $user): Builder
    {
        return ScheduleSlot::query()
            ->where('university_id', $user->university_id)
            ->whereHas(
                'responsibles',
                fn (Builder $query) => $query->where('users.id', $user->id)
            );
    }

    private function mapTodaySession(ScheduleSlot $slot, User $user): array
    {
        $appointmentsCount = $this->appointmentsForSlotQuery($slot)->count();

        $studentsCount = $slot->enrollments
            ->where('status', '!=', ScheduleEnrollment::STATUS_CANCELED)
            ->unique('student_id')
            ->count();

        return [
            'id' => $slot->id,
            'clinic_id' => $slot->clinic_id,
            'period_id' => $slot->period_id,
            'date' => $slot->date?->format('Y-m-d'),
            'start_time' => $this->formatTime($slot->start_time),
            'end_time' => $this->formatTime($slot->end_time),
            'clinic' => $slot->clinic?->name,
            'period' => $this->periodLabel($slot),
            'specialties' => $slot->clinic?->specialties
                ?->pluck('name')
                ->filter()
                ->values()
                ->all() ?? [],
            'appointments_count' => $appointmentsCount,
            'students_count' => $studentsCount,
            'can_open_attendance' => $user->can('attendance.view'),

        ];
    }

    public function upcomingSessions(User $user, int $perPage): LengthAwarePaginator
    {
        return $this->professorSlotsQuery($user)
            ->whereDate('date', '>', today())
            ->with([
                'clinic:id,name',
                'period:id,academic_year,semester,calendar_year',
            ])
            ->orderBy('date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->paginate($perPage);
    }

    public function appointmentsForSession(User $user, ScheduleSlot $slot, int $perPage): LengthAwarePaginator
    {
        abort_unless(
            $this->professorSlotsQuery($user)->whereKey($slot->id)->exists(),
            404,
        );

        return $this->appointmentsForSlotQuery($slot)
            ->with([
                'patient:id,name,code',
                'student.person:id,name',
            ])
            ->orderBy('scheduled_start_at')
            ->paginate($perPage);
    }

    private function appointmentsForSlotQuery(ScheduleSlot $slot): Builder
    {
        return Appointment::query()
            ->whereIn('status', [
                Appointment::STATUS_SCHEDULED,
                Appointment::STATUS_CONFIRMED,
                Appointment::STATUS_WAITING,
            ])
            ->whereHas('enrollment', function (Builder $query) use ($slot) {
                $query
                    ->where('schedule_slot_id', $slot->id)
                    ->where('status', '!=', ScheduleEnrollment::STATUS_CANCELED);
            });
    }

    private function periodLabel(ScheduleSlot $slot): ?string
    {
        if (! $slot->period) {
            return null;
        }

        return $slot->period->label;
    }

    private function formatTime(mixed $time): ?string
    {
        if ($time === null || $time === '') {
            return null;
        }

        return substr((string) $time, 0, 5);
    }
}
