<?php

namespace Tests\Feature;

use App\Jobs\ProcessOpenScheduleJob;
use App\Models\Clinic;
use App\Models\Period;
use App\Models\Permission;
use App\Models\Person;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleEnrollmentCapacityTest extends TestCase
{
    use RefreshDatabase;

    private University $university;

    private Period $period;

    private Clinic $clinic;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();

        $this->university = University::factory()->create();
        $this->period = Period::create([
            'university_id' => $this->university->id,
            'academic_year' => 5,
            'semester' => 1,
            'calendar_year' => (int) now()->year,
        ]);
        $this->clinic = Clinic::create([
            'university_id' => $this->university->id,
            'name' => 'Clínica de teste',
            'active' => true,
        ]);
        $this->staff = User::factory()->create(['university_id' => $this->university->id]);
        $this->staff->givePermissionTo(
            Permission::findOrCreate('open-schedule-management.enrollStudent', 'web'),
            Permission::findOrCreate('open-schedule-management.createSlot', 'web'),
            Permission::findOrCreate('open-schedule-management.updateSlot', 'web'),
            Permission::findOrCreate('open-schedule-management-student.view', 'web'),
        );
    }

    public function test_staff_enrollment_reserves_at_most_the_capacity_and_rejects_a_batch_atomically(): void
    {
        $unlimited = $this->makeSlot(0, 1);
        $limited = $this->makeSlot(1, 2);
        $first = $this->makeStudent();
        $second = $this->makeStudent();

        $this->actingAs($this->staff)
            ->postJson(route('schedules.enrollment.store'), [
                'schedule_slot_ids' => [$unlimited->id, $limited->id],
                'student_ids' => [$first->id, $second->id],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('capacity');
        $this->assertDatabaseCount('schedule_enrollments', 0);

        $this->postJson(route('schedules.enrollment.store'), [
            'schedule_slot_ids' => [$limited->id],
            'student_ids' => [$first->id, $first->id],
        ])->assertOk();
        $this->assertDatabaseCount('schedule_enrollments', 1);

        $this->getJson(route('schedules.enrollment.slots.students', [
            'slot' => $limited,
            'include_capacity' => 1,
        ]))->assertOk()
            ->assertJsonPath('available_slots', 1)
            ->assertJsonCount(1, 'students')
            ->assertJsonPath('students.0.value', $first->id);

        $this->getJson(route('schedules.enrollment.openClinic.table', [
            'clinic' => $this->clinic,
            'date' => $limited->date->toDateString(),
        ]))->assertOk()->assertJsonPath('slots.data.0.remaining_seats', 0);
    }

    public function test_student_can_reenroll_when_a_seat_is_free_in_single_and_batch_requests(): void
    {
        $single = $this->makeSlot(1, 1);
        $batch = $this->makeSlot(1, 2);
        $student = $this->makeStudent();
        $other = $this->makeStudent();
        $routes = [
            'schedules.enrollment.enrollSlot' => [$single, ['slot_id' => $single->id]],
            'schedules.enrollment.slots.enrollment.multiple' => [$batch, ['slot_ids' => [$batch->id]]],
        ];

        $this->actingAs($student->user);

        foreach ($routes as $route => [$slot, $payload]) {
            $archived = $slot->enrollments()->create([
                'student_id' => $student->id,
                'status' => ScheduleEnrollment::STATUS_CANCELED,
            ]);
            $archived->delete();
            $occupant = $slot->enrollments()->create(['student_id' => $other->id]);

            $this->postJson(route($route), $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors('capacity');
            $this->assertSoftDeleted($archived);

            $occupant->update(['status' => ScheduleEnrollment::STATUS_CANCELED]);
            $this->postJson(route($route), $payload)->assertOk();
            $this->assertNotSoftDeleted($archived);
            $this->assertSame(ScheduleEnrollment::STATUS_ACTIVE, $archived->fresh()->status);
            $this->assertSame(1, $slot->occupiedEnrollments()->count());
        }
    }

    public function test_zero_and_null_capacity_allow_multiple_students(): void
    {
        $first = $this->makeStudent();
        $second = $this->makeStudent();
        $zero = $this->makeSlot(0, 1);
        $this->actingAs($this->staff);
        $openDay = [
            'period_id' => $this->period->id,
            'responsible_ids' => [],
            'date' => now()->addDays(2)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'available_slots' => null,
            'allow_student_enrollment' => false,
            'allow_student_booking' => false,
            'allow_procedure_booking' => false,
        ];
        $nullCapacity = $this->postJson(route('schedules.openClinics.storeDay', $this->clinic), $openDay)
            ->assertOk()
            ->assertJsonPath('slots.0.available_slots', 0)
            ->json('slots.0.id');

        $this->postJson(route('schedules.enrollment.store'), [
            'schedule_slot_ids' => [$zero->id, $nullCapacity],
            'student_ids' => [$first->id, $second->id],
        ])->assertOk();
        $this->assertDatabaseCount('schedule_enrollments', 4);

        $this->getJson(route('schedules.enrollment.openClinic.table', [
            'clinic' => $this->clinic,
            'date' => $zero->date->toDateString(),
        ]))->assertOk()->assertJsonPath('slots.data.0.remaining_seats', null);

        $this->patchJson(route('schedules.slots.update', $zero), [
            ...$openDay,
            'date' => $zero->date->toDateString(),
            'available_slots' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('available_slots');
        $this->assertSame(0, $zero->fresh()->available_slots);
    }

    public function test_automatic_enrollment_fills_only_the_available_seats(): void
    {
        $limited = $this->makeSlot(1, 1);
        $unlimited = $this->makeSlot(0, 2);
        $first = $this->makeStudent();
        $second = $this->makeStudent();
        $job = new ProcessOpenScheduleJob([$limited, $unlimited], ['allow_student_enrollment' => true]);

        app()->call([$job, 'handle']);
        app()->call([$job, 'handle']);

        $this->assertSame([$first->id], $limited->occupiedEnrollments()->pluck('student_id')->all());
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $unlimited->occupiedEnrollments()->pluck('student_id')->all(),
        );

        $removed = $unlimited->enrollments()->where('student_id', $first->id)->firstOrFail();
        $removed->update(['status' => ScheduleEnrollment::STATUS_CANCELED]);
        $removed->delete();

        app()->call([$job, 'handle']);
        $this->assertSoftDeleted($removed);
        $this->assertSame([$second->id], $unlimited->occupiedEnrollments()->pluck('student_id')->all());
    }

    public function test_batch_edit_fills_each_sessions_seats_when_automatic_enrollment_is_enabled(): void
    {
        $unlimited = $this->makeSlot(0, 1);
        $limited = $this->makeSlot(2, 2);
        $first = $this->makeStudent();
        $second = $this->makeStudent();
        $third = $this->makeStudent();
        $outsidePeriod = $this->makeStudent();
        $outsidePeriod->currentPeriod()->delete();

        $unlimited->enrollments()->create(['student_id' => $outsidePeriod->id]);
        $previous = $limited->enrollments()->create(['student_id' => $first->id]);
        $canceled = $unlimited->enrollments()->create([
            'student_id' => $third->id,
            'status' => ScheduleEnrollment::STATUS_CANCELED,
        ]);
        $canceled->delete();

        $payload = [
            'ids' => [$unlimited->id, $limited->id],
            'start_time' => '08:00',
            'end_time' => '12:00',
            'allow_student_booking' => true,
            'allow_procedure_booking' => false,
        ];

        $this->actingAs($this->staff)->putJson(route('schedules.slots.multiple.update'), [
            ...$payload,
            'allow_student_enrollment' => false,
        ])->assertOk();
        $this->assertSame(1, $unlimited->occupiedEnrollments()->count());
        $this->assertSame(1, $limited->occupiedEnrollments()->count());

        $payload['allow_student_enrollment'] = true;
        $this->putJson(route('schedules.slots.multiple.update'), $payload)->assertOk();
        $this->putJson(route('schedules.slots.multiple.update'), $payload)->assertOk();

        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id, $third->id, $outsidePeriod->id],
            $unlimited->occupiedEnrollments()->pluck('student_id')->all(),
        );
        $this->assertEqualsCanonicalizing(
            [$first->id, $second->id],
            $limited->occupiedEnrollments()->pluck('student_id')->all(),
        );
        $this->assertNotSoftDeleted($previous);
        $this->assertNotSoftDeleted($canceled);
        $this->assertSame(ScheduleEnrollment::STATUS_ACTIVE, $canceled->fresh()->status);
    }

    private function makeSlot(int $capacity, int $daysFromToday): ScheduleSlot
    {
        return ScheduleSlot::create([
            'university_id' => $this->university->id,
            'clinic_id' => $this->clinic->id,
            'period_id' => $this->period->id,
            'date' => now()->addDays($daysFromToday)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'available_slots' => $capacity,
            'allow_student_booking' => true,
            'allow_student_enrollment' => true,
        ]);
    }

    private function makeStudent(): Student
    {
        $user = User::factory()->create(['university_id' => $this->university->id]);
        $user->givePermissionTo(Permission::findOrCreate('open-schedule-management-student.enroll', 'web'));
        $person = Person::create([
            'university_id' => $this->university->id,
            'user_id' => $user->id,
            'name' => 'Aluno '.$user->id,
        ]);
        $student = Student::create([
            'university_id' => $this->university->id,
            'user_id' => $user->id,
            'person_id' => $person->id,
            'registration' => 'RA'.$user->id,
        ]);
        $student->currentPeriod()->create([
            'period_id' => $this->period->id,
            'started_at' => today(),
            'is_current' => true,
        ]);

        return $student->load('user');
    }
}
