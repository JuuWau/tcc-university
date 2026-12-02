<?php

namespace Tests\Feature;

use App\Constants\ActivityLogPrefixes;
use App\Constants\ActivityModules;
use App\Constants\StudentPeriodExitReasons;
use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Period;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class StudentClinicAttendanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_and_previous_clinics_report_distinct_days_and_recorded_attendance(): void
    {
        $university = University::factory()->create();
        $student = $this->makeStudent($university);
        $otherStudent = $this->makeStudent($university);
        $role = Role::forceCreate(['id' => Role::STUDENT, 'name' => 'Student', 'slug' => 'student', 'guard_name' => 'web']);
        $student->user->assignRole($role);
        $student->user->givePermissionTo(Permission::findOrCreate('students.personal-page.view', 'web'));

        $current = Period::query()->create(['university_id' => $university->id, 'calendar_year' => 2026, 'semester' => 2, 'academic_year' => 4]);
        $previous = Period::query()->create(['university_id' => $university->id, 'calendar_year' => 2025, 'semester' => 2, 'academic_year' => 3]);
        $student->periods()->attach([
            $current->id => ['is_current' => true, 'started_at' => '2026-08-01', 'ended_at' => null],
            $previous->id => ['is_current' => false, 'started_at' => '2025-08-01', 'ended_at' => '2025-12-31'],
        ]);

        $clinic = Clinic::query()->create(['university_id' => $university->id, 'name' => 'Clínica de Endodontia', 'active' => true]);
        $pendingClinic = Clinic::query()->create(['university_id' => $university->id, 'name' => 'Clínica de Prótese', 'active' => true]);
        $canceledClinic = Clinic::query()->create(['university_id' => $university->id, 'name' => 'Clínica de Triagem', 'active' => true]);

        foreach ([
            [$clinic, $current, '2026-08-03', '08:00', ScheduleEnrollment::STATUS_ATTENDED],
            [$clinic, $current, '2026-08-03', '14:00', ScheduleEnrollment::STATUS_MISSED],
            [$clinic, $current, '2026-08-10', '08:00', ScheduleEnrollment::STATUS_MISSED],
            [$clinic, $current, '2026-08-17', '08:00', ScheduleEnrollment::STATUS_ACTIVE],
            [$clinic, $current, '2026-08-24', '08:00', ScheduleEnrollment::STATUS_CANCELED],
            [$pendingClinic, $current, '2026-08-04', '08:00', ScheduleEnrollment::STATUS_ACTIVE],
            [$canceledClinic, $current, '2026-08-05', '08:00', ScheduleEnrollment::STATUS_CANCELED],
            [$clinic, $previous, '2025-08-04', '08:00', ScheduleEnrollment::STATUS_ATTENDED],
            [$clinic, $previous, '2025-08-11', '08:00', ScheduleEnrollment::STATUS_ATTENDED],
            [$clinic, $previous, '2025-08-18', '08:00', ScheduleEnrollment::STATUS_MISSED],
        ] as [$site, $period, $date, $startTime, $status]) {
            $slot = $this->openSlot($site, $period, $date, $startTime);
            $slot->enrollments()->create(['student_id' => $student->id, 'status' => $status]);
        }

        $deletedSlot = $this->openSlot($clinic, $current, '2026-08-31', '08:00');
        $deletedSlot->enrollments()->create(['student_id' => $student->id, 'status' => ScheduleEnrollment::STATUS_MISSED]);
        $deletedSlot->delete();

        $otherDay = $this->openSlot($clinic, $current, '2026-09-07', '08:00');
        $otherDay->enrollments()->create(['student_id' => $otherStudent->id, 'status' => ScheduleEnrollment::STATUS_ATTENDED]);
        $deletedEnrollment = $otherDay->enrollments()->create([
            'student_id' => $student->id,
            'status' => ScheduleEnrollment::STATUS_ATTENDED,
        ]);
        $deletedEnrollment->delete();

        $params = ['student' => $student, 'per_page' => 2];
        $this->actingAs($student->user)
            ->getJson(route('students.clinicAttendance', $params))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.clinic.id', $clinic->id)
            ->assertJsonPath('data.0.period.id', $current->id)
            ->assertJsonPath('data.0.is_current_period', true)
            ->assertJsonPath('data.0.open_days', 5)
            ->assertJsonPath('data.0.enrolled_days', 3)
            ->assertJsonPath('data.0.attended_days', 1)
            ->assertJsonPath('data.0.missed_days', 1)
            ->assertJsonPath('data.0.attendance_percentage', 50)
            ->assertJsonPath('data.0.fully_enrolled', false)
            ->assertJsonPath('data.1.clinic.id', $pendingClinic->id)
            ->assertJsonPath('data.1.attendance_percentage', null)
            ->assertJsonPath('data.1.fully_enrolled', true);

        $this->getJson(route('students.clinicAttendance', $params + ['page' => 2]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('data.0.clinic.id', $clinic->id)
            ->assertJsonPath('data.0.period.name', '3º ano 2º semestre de 2025')
            ->assertJsonPath('data.0.is_current_period', false)
            ->assertJsonPath('data.0.enrolled_days', 3)
            ->assertJsonPath('data.0.missed_days', 1)
            ->assertJsonPath('data.0.attendance_percentage', 66.7)
            ->assertJsonPath('data.0.fully_enrolled', true);

        $this->getJson(route('students.clinicAttendance', $otherStudent))->assertForbidden();
    }

    public function test_changing_period_preserves_clinic_days_that_have_already_started(): void
    {
        $this->travelTo(Carbon::parse('2026-10-12 10:00:00'));

        $university = University::factory()->create();
        $student = $this->makeStudent($university);
        $admin = User::factory()->for($university)->create();
        $role = Role::forceCreate(['id' => Role::ADMIN, 'name' => 'Admin', 'slug' => 'admin', 'guard_name' => 'web']);
        $admin->assignRole($role);
        $admin->givePermissionTo([
            Permission::findOrCreate('students.personal-page.updateHeaderData', 'web'),
            Permission::findOrCreate('students.personal-page.view', 'web'),
        ]);

        $previous = Period::query()->create(['university_id' => $university->id, 'calendar_year' => 2026, 'semester' => 2, 'academic_year' => 3]);
        $next = Period::query()->create(['university_id' => $university->id, 'calendar_year' => 2027, 'semester' => 1, 'academic_year' => 4]);
        $student->periods()->attach($previous->id, ['is_current' => true, 'started_at' => '2026-08-01']);

        $clinic = Clinic::query()->create(['university_id' => $university->id, 'name' => 'Endodontia', 'active' => true]);
        $futureClinic = Clinic::query()->create(['university_id' => $university->id, 'name' => 'Prótese', 'active' => true]);
        $patient = Patient::query()->create([
            'university_id' => $university->id,
            'name' => 'Paciente Teste',
            'patient_type' => 'adult',
            'code' => 'A-0001',
            'status' => Patient::STATUS_ATIVO,
        ]);

        $expectedEnrollments = [];
        $expectedAppointments = [];
        foreach ([
            ['2026-10-05', '08:00', ScheduleEnrollment::STATUS_ATTENDED, ScheduleEnrollment::STATUS_ATTENDED],
            ['2026-10-06', '08:00', ScheduleEnrollment::STATUS_MISSED, ScheduleEnrollment::STATUS_MISSED],
            ['2026-10-09', '08:00', ScheduleEnrollment::STATUS_ACTIVE, ScheduleEnrollment::STATUS_ACTIVE],
            ['2026-10-12', '08:00', ScheduleEnrollment::STATUS_ACTIVE, ScheduleEnrollment::STATUS_ACTIVE],
            ['2026-10-12', '14:00', ScheduleEnrollment::STATUS_ACTIVE, ScheduleEnrollment::STATUS_CANCELED],
            ['2026-10-13', '08:00', ScheduleEnrollment::STATUS_ACTIVE, ScheduleEnrollment::STATUS_CANCELED],
        ] as [$date, $startTime, $status, $expectedStatus]) {
            $slot = $this->openSlot($clinic, $previous, $date, $startTime);
            $enrollment = $slot->enrollments()->create(['student_id' => $student->id, 'status' => $status]);
            $expectedEnrollments[$enrollment->id] = $expectedStatus;

            if ($status === ScheduleEnrollment::STATUS_ACTIVE) {
                $start = Carbon::parse("{$date} {$startTime}");
                $appointment = $enrollment->appointments()->create([
                    'patient_id' => $patient->id,
                    'student_id' => $student->id,
                    'scheduled_start_at' => $start,
                    'scheduled_end_at' => $start->copy()->addHour(),
                    'status' => Appointment::STATUS_SCHEDULED,
                ]);
                $expectedAppointments[$appointment->id] = $expectedStatus === ScheduleEnrollment::STATUS_CANCELED
                    ? Appointment::STATUS_CANCELED
                    : Appointment::STATUS_SCHEDULED;
            }
        }

        $futureEnrollment = $this->openSlot($futureClinic, $previous, '2026-10-14', '08:00')
            ->enrollments()->create(['student_id' => $student->id, 'status' => ScheduleEnrollment::STATUS_ACTIVE]);
        $expectedEnrollments[$futureEnrollment->id] = ScheduleEnrollment::STATUS_CANCELED;

        $this->actingAs($admin);
        $academicDataUrl = route('students.update.academic-data', $student);
        $transfer = ['registration' => 'RA-Novo', 'period' => $next->id];

        $this->patchJson($academicDataUrl, $transfer)->assertUnprocessable()->assertJsonValidationErrors('period_change_reason');
        $this->patchJson($academicDataUrl, $transfer + ['period_change_reason' => 'unknown'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('period_change_reason');
        $this->assertSame($student->registration, $student->fresh()->registration);
        $this->assertEquals($previous->id, $student->currentPeriod()->value('period_id'));
        $this->assertDatabaseHas('schedule_enrollments', [
            'id' => $futureEnrollment->id,
            'status' => ScheduleEnrollment::STATUS_ACTIVE,
        ]);

        $this->patchJson($academicDataUrl, [
            'registration' => 'RA-Atualizado',
            'period' => $previous->id,
        ])->assertOk();

        $this->patchJson($academicDataUrl, $transfer + ['period_change_reason' => StudentPeriodExitReasons::PROGRESSION])
            ->assertOk();

        $this->assertEquals($next->id, $student->currentPeriod()->value('period_id'));
        $this->assertDatabaseHas('student_periods', [
            'student_id' => $student->id,
            'period_id' => $previous->id,
            'is_current' => false,
            'ended_at' => '2026-10-12',
            'exit_reason' => StudentPeriodExitReasons::PROGRESSION,
        ]);
        foreach ($expectedEnrollments as $id => $status) {
            $this->assertDatabaseHas('schedule_enrollments', ['id' => $id, 'status' => $status, 'deleted_at' => null]);
        }
        foreach ($expectedAppointments as $id => $status) {
            $this->assertDatabaseHas('appointments', ['id' => $id, 'status' => $status, 'deleted_at' => null]);
        }

        $log = ActivityLog::query()
            ->where('model_type', $student->getMorphClass())
            ->where('model_id', $student->id)
            ->where('module', ActivityModules::STUDENTS)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(['old' => $previous->id, 'new' => $next->id], $log->changes['period_id']);
        $this->assertSame('Progressão de período', $log->changes['period_change_reason']['new']);
        $this->assertSame(
            array_keys($expectedEnrollments, ScheduleEnrollment::STATUS_CANCELED, true),
            $log->changes['canceled_enrollment_ids']['new'],
        );

        $this->getJson(route('students.clinicAttendance', $student))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.period.id', $previous->id)
            ->assertJsonPath('data.0.period.ended_on', '2026-10-12')
            ->assertJsonPath('data.0.period.exit_reason', StudentPeriodExitReasons::PROGRESSION)
            ->assertJsonPath('data.0.period.exit_reason_label', 'Progressão de período')
            ->assertJsonPath('data.0.is_current_period', false)
            ->assertJsonPath('data.0.open_days', 5)
            ->assertJsonPath('data.0.enrolled_days', 4)
            ->assertJsonPath('data.0.canceled_days_by_period_change', 1)
            ->assertJsonPath('data.0.fully_enrolled', false)
            ->assertJsonPath('data.0.attended_days', 1)
            ->assertJsonPath('data.0.missed_days', 1)
            ->assertJsonPath('data.0.attendance_percentage', 50)
            ->assertJsonPath('data.1.clinic.id', $futureClinic->id)
            ->assertJsonPath('data.1.open_days', 1)
            ->assertJsonPath('data.1.enrolled_days', 0)
            ->assertJsonPath('data.1.canceled_days_by_period_change', 1)
            ->assertJsonPath('data.1.attendance_percentage', null);

        $this->patchJson($academicDataUrl, [
            'registration' => 'RA-Novo',
            'period' => $previous->id,
            'period_change_reason' => StudentPeriodExitReasons::REGISTRATION_CORRECTION,
        ])->assertOk();
        $this->assertDatabaseHas('student_periods', [
            'student_id' => $student->id,
            'period_id' => $previous->id,
            'is_current' => true,
            'ended_at' => null,
            'exit_reason' => null,
        ]);
        $this->assertSame('Progressão de período', $log->fresh()->changes['period_change_reason']['new']);

        $this->getJson(route('students.clinicAttendance', $student))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.clinic.id', $futureClinic->id)
            ->assertJsonPath('data.1.is_current_period', true)
            ->assertJsonPath('data.1.period.ended_on', null)
            ->assertJsonPath('data.1.period.exit_reason', null)
            ->assertJsonPath('data.1.canceled_days_by_period_change', 1);

        $this->patchJson($academicDataUrl, $transfer + ['period_change_reason' => StudentPeriodExitReasons::REALLOCATION])
            ->assertOk();
        $this->getJson(route('students.clinicAttendance', $student))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.clinic.id', $futureClinic->id)
            ->assertJsonPath('data.1.is_current_period', false)
            ->assertJsonPath('data.1.period.exit_reason', StudentPeriodExitReasons::REALLOCATION)
            ->assertJsonPath('data.1.canceled_days_by_period_change', 1);
    }

    public function test_bulk_transfer_requires_a_reason_only_when_a_current_period_changes(): void
    {
        $university = University::factory()->create();
        $unassigned = $this->makeStudent($university);
        $alreadyInTarget = $this->makeStudent($university);
        $transferStudent = $this->makeStudent($university);
        $admin = User::factory()->for($university)->create();
        $admin->assignRole(Role::forceCreate(['id' => Role::ADMIN, 'name' => 'Admin', 'slug' => 'admin', 'guard_name' => 'web']));
        $admin->givePermissionTo(Permission::findOrCreate('students.bulkChangePeriod', 'web'));

        $previous = Period::query()->create(['university_id' => $university->id, 'calendar_year' => 2026, 'semester' => 2, 'academic_year' => 3]);
        $target = Period::query()->create(['university_id' => $university->id, 'calendar_year' => 2027, 'semester' => 1, 'academic_year' => 4]);
        $unassigned->periods()->attach($previous->id, [
            'is_current' => true,
            'started_at' => '2026-08-01',
            'ended_at' => '2026-08-20',
            'exit_reason' => StudentPeriodExitReasons::REGISTRATION_CORRECTION,
        ]);
        $alreadyInTarget->periods()->attach($target->id, ['is_current' => true, 'started_at' => '2026-08-01']);
        $transferStudent->periods()->attach($previous->id, ['is_current' => true, 'started_at' => '2026-08-01']);

        $this->actingAs($admin);
        $bulkUrl = route('students.bulk-period');
        $transfer = [
            'student_ids' => [$unassigned->id, $alreadyInTarget->id, $transferStudent->id],
            'period' => $target->id,
        ];

        $this->patchJson($bulkUrl, $transfer)->assertUnprocessable()->assertJsonValidationErrors('period_change_reason');
        $this->assertNull($unassigned->currentPeriod()->value('period_id'));
        $this->assertEquals($previous->id, $transferStudent->currentPeriod()->value('period_id'));

        $this->patchJson($bulkUrl, [
            'student_ids' => [$unassigned->id, $alreadyInTarget->id],
            'period' => $target->id,
        ])->assertOk();
        $this->assertEquals($target->id, $unassigned->currentPeriod()->value('period_id'));
        $this->assertDatabaseHas('student_periods', [
            'student_id' => $unassigned->id,
            'period_id' => $previous->id,
            'ended_at' => '2026-08-20',
            'exit_reason' => StudentPeriodExitReasons::REGISTRATION_CORRECTION,
        ]);

        $this->patchJson($bulkUrl, $transfer + ['period_change_reason' => StudentPeriodExitReasons::REALLOCATION])->assertOk();
        $this->assertEquals($target->id, $transferStudent->currentPeriod()->value('period_id'));
        $this->assertDatabaseHas('student_periods', [
            'student_id' => $transferStudent->id,
            'period_id' => $previous->id,
            'is_current' => false,
            'exit_reason' => StudentPeriodExitReasons::REALLOCATION,
        ]);
        $this->assertDatabaseHas('student_periods', [
            'student_id' => $alreadyInTarget->id,
            'period_id' => $target->id,
            'is_current' => true,
            'exit_reason' => null,
        ]);
    }

    public function test_a_previous_period_counts_all_open_days_even_after_the_recorded_exit(): void
    {
        $this->travelTo(Carbon::parse('2026-10-12 10:00:00'));

        $university = University::factory()->create();
        $student = $this->makeStudent($university);
        $role = Role::forceCreate(['id' => Role::STUDENT, 'name' => 'Student', 'slug' => 'student', 'guard_name' => 'web']);
        $student->user->assignRole($role);
        $student->user->givePermissionTo(Permission::findOrCreate('students.personal-page.view', 'web'));

        $previous = Period::query()->create(['university_id' => $university->id, 'calendar_year' => 2026, 'semester' => 1, 'academic_year' => 4]);
        $current = Period::query()->create(['university_id' => $university->id, 'calendar_year' => 2026, 'semester' => 2, 'academic_year' => 4]);
        $student->periods()->attach([
            $previous->id => ['is_current' => false, 'started_at' => '2026-03-01'],
            $current->id => ['is_current' => true, 'started_at' => '2026-10-12'],
        ]);

        $clinic = Clinic::query()->create(['university_id' => $university->id, 'name' => 'Clínica Multiclínica', 'active' => true]);
        $this->openSlot($clinic, $previous, '2026-10-09', '08:00')
            ->enrollments()->create(['student_id' => $student->id, 'status' => ScheduleEnrollment::STATUS_ATTENDED]);

        for ($offset = 0; $offset < 12; $offset++) {
            $this->openSlot($clinic, $previous, now()->addDays($offset)->toDateString(), '14:00')
                ->enrollments()->create(['student_id' => $student->id, 'status' => ScheduleEnrollment::STATUS_CANCELED]);
        }

        ActivityLogService::updated(ActivityModules::STUDENTS, 'Atualizou os dados acadêmicos.', $student, [
            ActivityLogPrefixes::PERIOD => ['old' => [$previous->label], 'new' => [$current->label]],
        ]);

        $this->actingAs($student->user)
            ->getJson(route('students.clinicAttendance', $student))
            ->assertOk()
            ->assertJsonPath('data.0.period.ended_on', '2026-10-12')
            ->assertJsonPath('data.0.period.exit_reason', null)
            ->assertJsonPath('data.0.open_days', 13)
            ->assertJsonPath('data.0.enrolled_days', 1)
            ->assertJsonPath('data.0.canceled_days_by_period_change', 0)
            ->assertJsonPath('data.0.fully_enrolled', false)
            ->assertJsonPath('data.0.attendance_percentage', 100);
    }

    private function makeStudent(University $university): Student
    {
        $user = User::factory()->for($university)->create();
        $person = $user->person()->create(['university_id' => $university->id, 'name' => 'Estudante '.$user->id]);

        return $user->student()->create([
            'university_id' => $university->id,
            'person_id' => $person->id,
            'registration' => 'RA'.$user->id,
        ]);
    }

    private function openSlot(Clinic $clinic, Period $period, string $date, string $startTime): ScheduleSlot
    {
        return ScheduleSlot::query()->create([
            'university_id' => $clinic->university_id,
            'clinic_id' => $clinic->id,
            'period_id' => $period->id,
            'date' => $date,
            'start_time' => $startTime,
            'end_time' => $startTime === '08:00' ? '12:00' : '18:00',
            'available_slots' => 4,
        ]);
    }
}
