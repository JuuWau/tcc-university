<?php

namespace Tests\Feature;

use App\Actions\Appointments\MarkPastScheduledAppointmentsAsNoShowAction;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Period;
use App\Models\Person;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use App\Services\AppointmentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentConflictTest extends TestCase
{
    use RefreshDatabase;

    private University $university;

    private Period $period;

    private Student $student;

    private Patient $patient;

    private Carbon $start;

    private Carbon $end;

    protected function setUp(): void
    {
        parent::setUp();

        $this->university = University::factory()->create();

        $this->period = Period::query()->create([
            'university_id' => $this->university->id,
            'academic_year' => 5,
            'semester' => 1,
            'calendar_year' => (int) now()->year,
        ]);

        $studentUser = User::factory()->create(['university_id' => $this->university->id]);

        $person = Person::query()->create([
            'university_id' => $this->university->id,
            'user_id' => $studentUser->id,
            'name' => 'Aluno',
        ]);

        $this->student = Student::query()->create([
            'university_id' => $this->university->id,
            'user_id' => $studentUser->id,
            'person_id' => $person->id,
            'registration' => 'RA000001',
        ]);

        $this->patient = Patient::query()->create([
            'university_id' => $this->university->id,
            'name' => 'Paciente',
            'patient_type' => 'adult',
            'code' => 'A-0001',
            'status' => Patient::STATUS_ATIVO,
        ]);

        $this->start = now()->addDay()->setTime(9, 0);
        $this->end = now()->addDay()->setTime(10, 0);
    }

    public function test_appointment_in_same_clinic_and_time_conflicts(): void
    {
        $enrollment = $this->makeEnrollment('Clínica A');
        $this->makeAppointment($enrollment, Appointment::STATUS_SCHEDULED);

        $this->expectException(\DomainException::class);

        $this->assertNoConflict($enrollment);
    }

    public function test_waiting_appointment_occupies_the_time(): void
    {
        $enrollment = $this->makeEnrollment('Clínica A');
        $this->makeAppointment($enrollment, Appointment::STATUS_WAITING);

        $this->expectException(\DomainException::class);

        $this->assertNoConflict($enrollment);
    }

    public function test_same_time_in_another_clinic_can_be_stored(): void
    {
        $this->makeAppointment($this->makeEnrollment('Clínica A'), Appointment::STATUS_SCHEDULED);
        $this->makeAppointment($this->makeEnrollment('Clínica B'), Appointment::STATUS_SCHEDULED);

        $this->assertSame(2, Appointment::query()->count());
    }

    public function test_appointment_in_another_clinic_does_not_conflict(): void
    {
        $this->makeAppointment($this->makeEnrollment('Clínica A'), Appointment::STATUS_CONFIRMED);

        $this->assertNoConflict($this->makeEnrollment('Clínica B'));

        $this->addToAssertionCount(1);
    }

    public function test_released_statuses_do_not_conflict(): void
    {
        $enrollment = $this->makeEnrollment('Clínica A');

        foreach ([Appointment::STATUS_CANCELED, Appointment::STATUS_NO_SHOW, Appointment::STATUS_RESCHEDULED] as $status) {
            $this->makeAppointment($enrollment, $status);
        }

        $this->assertNoConflict($enrollment);

        $this->addToAssertionCount(1);
    }

    public function test_ignored_appointment_does_not_conflict_with_itself(): void
    {
        $enrollment = $this->makeEnrollment('Clínica A');
        $appointment = $this->makeAppointment($enrollment, Appointment::STATUS_SCHEDULED);

        $this->assertNoConflict($enrollment, $appointment->id);

        $this->addToAssertionCount(1);
    }

    public function test_only_past_pending_appointments_are_marked_as_no_show(): void
    {
        $enrollment = $this->makeEnrollment('Clínica A');
        $expired = [
            $this->makeAppointment($enrollment, Appointment::STATUS_SCHEDULED),
            $this->makeAppointment($enrollment, Appointment::STATUS_CONFIRMED),
            $this->makeAppointment($enrollment, Appointment::STATUS_WAITING),
        ];
        $completed = $this->makeAppointment($enrollment, Appointment::STATUS_COMPLETED);
        $canceled = $this->makeAppointment($enrollment, Appointment::STATUS_CANCELED);

        $this->travelTo($completed->scheduled_end_at->copy()->addSecond());
        $endingNow = $this->makeAppointment($enrollment, Appointment::STATUS_CONFIRMED);
        $endingNow->update(['scheduled_end_at' => now()]);

        $this->artisan('appointments:mark-no-shows')
            ->expectsOutput('A rotina registrou 3 falta(s).')
            ->assertSuccessful();

        foreach ($expired as $appointment) {
            $this->assertSame(Appointment::STATUS_NO_SHOW, $appointment->refresh()->status);
        }

        $this->assertSame(Appointment::STATUS_COMPLETED, $completed->refresh()->status);
        $this->assertSame(Appointment::STATUS_CANCELED, $canceled->refresh()->status);
        $this->assertSame(Appointment::STATUS_CONFIRMED, $endingNow->refresh()->status);
        $this->assertSame(0, app(MarkPastScheduledAppointmentsAsNoShowAction::class)->execute());
    }

    private function assertNoConflict(ScheduleEnrollment $enrollment, ?int $ignoreAppointmentId = null): void
    {
        $method = new \ReflectionMethod(AppointmentService::class, 'assertNoConflict');

        $method->invoke(app(AppointmentService::class), $enrollment, $this->start, $this->end, $ignoreAppointmentId);
    }

    private function makeEnrollment(string $clinicName): ScheduleEnrollment
    {
        $clinic = Clinic::query()->create([
            'university_id' => $this->university->id,
            'name' => $clinicName,
            'active' => true,
        ]);

        $slot = ScheduleSlot::query()->create([
            'university_id' => $this->university->id,
            'period_id' => $this->period->id,
            'clinic_id' => $clinic->id,
            'date' => $this->start->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'available_slots' => 4,
        ]);

        return ScheduleEnrollment::query()->create([
            'schedule_slot_id' => $slot->id,
            'student_id' => $this->student->id,
            'status' => ScheduleEnrollment::STATUS_ACTIVE,
        ]);
    }

    private function makeAppointment(ScheduleEnrollment $enrollment, string $status): Appointment
    {
        return Appointment::query()->create([
            'schedule_enrollment_id' => $enrollment->id,
            'patient_id' => $this->patient->id,
            'student_id' => $this->student->id,
            'scheduled_start_at' => $this->start->copy()->addMinutes(30),
            'scheduled_end_at' => $this->end->copy()->addMinutes(30),
            'status' => $status,
        ]);
    }
}
