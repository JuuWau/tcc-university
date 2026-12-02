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
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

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
                return ScheduleSlot::query()
                        ->where('clinic_id', $clinic->id)
                        ->where('period_id', $periodId)
                        ->when(
                                $user->hasRole(Role::PROFESSOR),
                                fn($query) => $query->whereHas(
                                        'responsibles',
                                        fn($query) => $query->where('users.id', $user->id)
                                )
                        )
                        ->orderBy('date')
                        ->orderBy('start_time')
                        ->get();
        }

        public function getStudents(ScheduleSlot $slot): Collection
        {
                return ScheduleEnrollment::query()
                        ->with('student.person')
                        ->where('schedule_slot_id', $slot->id)
                        ->where('status', '!=', ScheduleEnrollment::STATUS_CANCELED)
                        ->get();
        }

        public function updateAttendance(ScheduleSlot $slot, array $data,): void
        {
                DB::transaction(function () use ($data, $slot) {

                        foreach ($data['students'] as $studentData) {

                                $enrollment = ScheduleEnrollment::query()
                                        ->whereKey($studentData['id'])
                                        ->where('schedule_slot_id', $slot->id)
                                        ->where('status', '!=', ScheduleEnrollment::STATUS_CANCELED)
                                        ->lockForUpdate()
                                        ->first();

                                if (!$enrollment) {
                                        continue;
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
                });
        }
}
