<?php

namespace App\Services;

use App\Constants\ActivityModules;
use App\Models\Appointment;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleEnrollmentService
{
        public function attachStudents(array $slotIds, array $studentIds, int $universityId): void
        {
                DB::transaction(function () use ($slotIds, $studentIds, $universityId) {
                        $slots = $this->lockSlots($slotIds, $universityId);
                        $students = $this->lockStudentsForEnrollment($universityId)
                                ->whereKey($studentIds)
                                ->get();

                        foreach ($slots as $slot) {
                                foreach ($students as $student) {
                                        $this->enrollStudent($slot, $student);
                                }
                        }
                });
        }

        /** The caller must hold a lock on the slot within its transaction. */
        public function enrollPeriodStudents(ScheduleSlot $slot, bool $restoreCanceled = false): void
        {
                if (!$slot->allow_student_enrollment) {
                        return;
                }

                $remainingSeats = $slot->remainingSeats();
                if ($remainingSeats === 0) {
                        return;
                }

                $studentIds = Student::query()
                        ->where('university_id', $slot->university_id)
                        ->whereHas('currentPeriod', fn ($query) => $query
                                ->where('period_id', $slot->period_id))
                        ->whereDoesntHave('enrollments', fn ($query) => $query
                                ->where('schedule_slot_id', $slot->id)
                                ->when(
                                        $restoreCanceled,
                                        fn ($query) => $query->where('status', '!=', ScheduleEnrollment::STATUS_CANCELED),
                                        fn ($query) => $query->withTrashed(),
                                ))
                        ->orderBy('id')
                        ->when($remainingSeats !== null, fn ($query) => $query->limit($remainingSeats))
                        ->pluck('id');

                $timestamp = now();
                $enrollments = $studentIds->map(fn (int $studentId) => [
                        'schedule_slot_id' => $slot->id,
                        'student_id' => $studentId,
                        'status' => ScheduleEnrollment::STATUS_ACTIVE,
                        'deleted_at' => null,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                ]);

                ScheduleEnrollment::query()->upsert(
                        $enrollments->all(),
                        ['schedule_slot_id', 'student_id'],
                        ['status', 'deleted_at', 'updated_at'],
                );
        }

        public function getSlotStudents(ScheduleSlot $slot)
        {
                return $slot->occupiedEnrollments()
                        ->with(['student' => fn ($query) => $query->withTrashed()->with('person')])
                        ->get()
                        ->map(fn (ScheduleEnrollment $enrollment) => [
                                'value' => $enrollment->student_id,
                                'label' => $enrollment->student->registration.' - '.$enrollment->student->person?->name,
                        ]);
        }

        public function removeStudentFromSlot(int $slotId, int $studentId)
        {
                DB::transaction(function () use ($slotId, $studentId) {
                        $slot = ScheduleSlot::with(['clinic', 'period'])->lockForUpdate()->findOrFail($slotId);

                        $enrollment = $slot->enrollments()
                                ->where('student_id', $studentId)
                                ->first();

                        if (!$enrollment) {
                                return;
                        }

                        $student = Student::with('person')->find($studentId);

                        $formattedDate = $slot
                                ? \Carbon\Carbon::parse($slot->date)->format('d/m/Y')
                                : null;

                        $clinicName = $slot?->clinic?->name ?? "ID: {$slot?->clinic_id}";
                        $periodName = $slot->period
                                ? $slot->period->label
                                : "ID: {$slot->period_id}";

                        $changes = ActivityLogService::getChanges($enrollment);

                        ActivityLogService::trackBelongsToChange(
                                $changes,
                                'schedule_slot_id',
                                'slot',
                                ScheduleSlot::class,
                                $slotId,
                                null,
                                fn(ScheduleSlot $slot) => "{$slot->date} {$slot->start_time} - {$slot->end_time}",
                        );

                        ActivityLogService::trackBelongsToChange(
                                $changes,
                                'student_id',
                                'estudante',
                                Student::class,
                                $studentId,
                                null,
                                fn(Student $student) => $student->person?->name ?? "ID: {$student->id}",
                        );

                        ActivityLogService::deleted(
                                ActivityModules::ENROLLMENTS,
                                "Matrícula do estudante {$student?->person?->name} removida da clínica {$clinicName}, período {$periodName}, no dia {$formattedDate}.",
                                $enrollment,
                                $changes,
                        );

                        $enrollment->update([
                                'status' => 'canceled',
                        ]);

                        Appointment::where('schedule_enrollment_id', $enrollment->id)
                                ->update([
                                        'status' => 'canceled',
                                ]);

                        Appointment::where('schedule_enrollment_id', $enrollment->id)
                                ->delete();

                        $enrollment->delete();
                });
        }

        public function enrollMultipleSlots(array $slotIds, int $studentId, int $universityId): void
        {
                DB::transaction(function () use ($slotIds, $studentId, $universityId) {
                        $slots = $this->lockSlots($slotIds, $universityId);
                        $student = $this->lockStudentsForEnrollment($universityId)->findOrFail($studentId);
                        $enrolledCount = 0;
                        $restoredCount = 0;

                        foreach ($slots as $slot) {
                                if (!$slot->allow_student_booking) {
                                        continue;
                                }

                                $enrollment = $this->enrollStudent($slot, $student);

                                if ($enrollment?->wasRecentlyCreated) {
                                        $enrolledCount++;
                                } elseif ($enrollment) {
                                        $restoredCount++;
                                }
                        }

                        if ($enrolledCount > 0 || $restoredCount > 0) {
                                ActivityLogService::created(
                                        ActivityModules::ENROLLMENTS,
                                        "Operação em massa: {$enrolledCount} novas matrículas e {$restoredCount} restauradas para '{$student->person?->name}'.",
                                        null,
                                        [
                                                'enrolled_count' => $enrolledCount,
                                                'restored_count' => $restoredCount,
                                                'student_id' => $studentId,
                                                'slot_ids' => $slotIds,
                                        ],
                                );
                        }
                });
        }

        public function enrollSlot(int $slotId, int $studentId, int $universityId): void
        {
                DB::transaction(function () use ($slotId, $studentId, $universityId) {
                        $slot = $this->lockSlots([$slotId], $universityId)->first();

                        if ($slot?->allow_student_booking) {
                                $student = $this->lockStudentsForEnrollment($universityId)->findOrFail($studentId);
                                $this->enrollStudent($slot, $student);
                        }
                });
        }

        private function lockSlots(array $slotIds, int $universityId): Collection
        {
                return ScheduleSlot::query()
                        ->with(['clinic', 'period'])
                        ->where('university_id', $universityId)
                        ->whereKey($slotIds)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();
        }

        private function lockStudentsForEnrollment(int $universityId): Builder
        {
                return Student::query()
                        ->with(['person', 'currentPeriod'])
                        ->where('university_id', $universityId)
                        ->orderBy('id')
                        ->lockForUpdate();
        }

        private function enrollStudent(ScheduleSlot $slot, Student $student): ?ScheduleEnrollment
        {
                $studentLabel = "{$student->registration} - {$student->person?->name}";
                if ($student->currentPeriod?->period_id !== $slot->period_id) {
                        throw ValidationException::withMessages([
                                'period' => "O estudante '{$studentLabel}' só pode ser inscrito em agendas do seu período atual.",
                        ]);
                }

                $enrollment = $slot->enrollments()->withTrashed()->where('student_id', $student->id)->first();

                if ($enrollment && !$enrollment->trashed() && $enrollment->status !== ScheduleEnrollment::STATUS_CANCELED) {
                        return null;
                }

                $date = $slot->date->format('d/m/Y');
                $start = substr($slot->start_time, 0, 5);
                if ($slot->remainingSeats() === 0) {
                        throw ValidationException::withMessages([
                                'capacity' => "Não é possível cadastrar mais estudantes. O limite de cadeiras foi atingido em {$date} às {$start}.",
                        ]);
                }

                $end = substr($slot->end_time, 0, 5);
                $slotLabel = "{$slot->clinic?->name} - {$slot->period?->label} ({$date} {$start} às {$end})";

                if ($enrollment) {
                        $oldStatus = $enrollment->status;
                        $enrollment->status = ScheduleEnrollment::STATUS_ACTIVE;
                        $enrollment->restore();

                        ActivityLogService::updated(
                                ActivityModules::ENROLLMENTS,
                                "Restaurou a matrícula de '{$studentLabel}' em {$slotLabel}.",
                                $enrollment,
                                [
                                        'status' => ['old' => $oldStatus, 'new' => $enrollment->status],
                                        'slot' => $slotLabel,
                                ],
                        );

                        return $enrollment;
                }

                $enrollment = $slot->enrollments()->create([
                        'student_id' => $student->id,
                        'status' => ScheduleEnrollment::STATUS_ACTIVE,
                ]);

                ActivityLogService::created(
                        ActivityModules::ENROLLMENTS,
                        "Matriculou '{$studentLabel}' em {$slotLabel}.",
                        $enrollment,
                        ['slot' => $slotLabel],
                );

                return $enrollment;
        }
}
