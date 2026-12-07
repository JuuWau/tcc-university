<?php

namespace App\Services;

use App\Constants\ActivityModules;
use App\Data\Attendance\AttendanceClinicsTableFiltersData;
use App\Models\Clinic;
use App\Models\Role;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
        public function listAvailableClinics(User $user, AttendanceClinicsTableFiltersData $filters): LengthAwarePaginator
        {
                $query = Clinic::query()
                        ->where('university_id', $user->university_id)
                        ->whereHas('scheduleSlots');

                if (!$user->hasRole(Role::ADMIN)) {
                        $query->whereHas('scheduleSlots.responsibles', function ($query) use ($user) {
                                $query->where('users.id', $user->id);
                        });
                }

                $query->when($filters->search, function ($query) use ($filters) {
                        $query->where(
                                'name',
                                'like',
                                '%' . $filters->search . '%'
                        );
                });

                return $query
                        ->orderBy('name')
                        ->paginate(
                                $filters->perPage,
                                ['*'],
                                'page',
                                $filters->page
                        );
        }

        public function getAvailableDates(Clinic $clinic, int $periodId, User $user): Collection
        {
                $isAdmin = $user->hasRole(Role::ADMIN);

                return ScheduleSlot::query()
                        ->where('clinic_id', $clinic->id)
                        ->where('period_id', $periodId)
                        ->when(! $isAdmin, fn ($query) => $query->where('date', '<=', today()))
                        ->when(
                                ! $isAdmin && $user->hasRole(Role::PROFESSOR),
                                fn($query) => $query->whereHas(
                                        'responsibles',
                                        fn($query) => $query->where('users.id', $user->id)
                                )->withExists([
                                        'attendanceReopenings as has_active_reopening' => fn ($query) => $query->activeFor($user),
                                ])
                        )
                        ->orderBy('date')
                        ->orderBy('start_time')
                        ->get();
        }

        public function getStudents(ScheduleSlot $slot): Collection
        {
                return $this->studentsQuery($slot)->get();
        }

        private function studentsQuery(ScheduleSlot $slot): Builder
        {
                return $slot->enrollments()->getQuery()
                        ->with('student.person')
                        ->where('status', '!=', ScheduleEnrollment::STATUS_CANCELED)
                        ->orderBy('id');
        }

        public function revision(Collection $enrollments): string
        {
                return hash('sha256', $enrollments->map(fn (ScheduleEnrollment $enrollment) =>
                        $enrollment->id.':'.$enrollment->status
                )->implode('|'));
        }

        public function updateAttendance(ScheduleSlot $slot, User $user, array $data): string
        {
                return DB::transaction(function () use ($data, $slot, $user) {
                        $slot = ScheduleSlot::query()->lockForUpdate()->findOrFail($slot->id);
                        $enrollments = $this->studentsQuery($slot)->lockForUpdate()->get()->keyBy('id');
                        Gate::forUser($user)->authorize('updateAttendance', $slot);

                        abort_unless($this->revision($enrollments) === $data['revision'], 409,
                                'A chamada foi alterada desde que você a abriu. Recarregue antes de salvar.');

                        foreach ($data['students'] as $index => $studentData) {
                                $enrollment = $enrollments->get($studentData['id']);

                                if (! $enrollment) {
                                        throw ValidationException::withMessages([
                                                "students.{$index}.id" => 'A inscrição não está disponível nesta sessão.',
                                        ]);
                                }

                                $enrollment->fill([
                                        'status' => ($studentData['attended'] ?? false)
                                                ? ScheduleEnrollment::STATUS_ATTENDED
                                                : ScheduleEnrollment::STATUS_MISSED,
                                ]);

                                $changes = ActivityLogService::getChanges($enrollment);

                                if (empty($changes)) {
                                        continue;
                                }

                                ActivityLogService::trackBelongsToChange(
                                        $changes,
                                        'student_id',
                                        'estudante',
                                        Student::class,
                                        $enrollment->student_id,
                                        $enrollment->student_id,
                                        fn(Student $student) =>
                                        $student->person?->name ?? "ID: {$student->id}",
                                );

                                $enrollment->save();

                                ActivityLogService::updated(
                                        ActivityModules::ENROLLMENTS,
                                        "Atualizou a presença do estudante '{$enrollment->student?->registration} - {$enrollment->student?->person?->name}' na agenda da clínica '{$slot->clinic?->name}'.",
                                        $enrollment,
                                        $changes,
                                );
                        }

                        return $this->revision($enrollments);
                });
        }
}
