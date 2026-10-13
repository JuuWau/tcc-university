<?php

namespace Tests\Feature;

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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UniversityIsolationTest extends TestCase
{
    use RefreshDatabase;

    private University $mine;

    private University $other;

    private Appointment $myAppointment;

    private Appointment $otherAppointment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mine = University::factory()->create();
        $this->other = University::factory()->create();

        $this->myAppointment = $this->makeAppointment($this->mine);
        $this->otherAppointment = $this->makeAppointment($this->other);
    }

    public function test_queries_only_return_records_of_the_authenticated_user_university(): void
    {
        $this->actingAs($this->makeUser($this->mine));

        $this->assertSame(1, Clinic::query()->count());
        $this->assertSame(1, Patient::query()->count());
        $this->assertSame(1, ScheduleSlot::query()->count());
        $this->assertSame(1, Student::query()->count());
        $this->assertSame([$this->myAppointment->id], Appointment::query()->pluck('id')->all());
        $this->assertSame(1, ScheduleEnrollment::query()->count());
    }

    public function test_records_of_another_university_are_not_found_by_id(): void
    {
        $this->actingAs($this->makeUser($this->mine));

        $this->assertNull(Appointment::query()->find($this->otherAppointment->id));
        $this->assertNull(ScheduleSlot::query()->find($this->otherAppointment->enrollment()->withoutGlobalScopes()->first()->schedule_slot_id));
    }

    public function test_route_model_binding_hides_records_of_another_university(): void
    {
        $user = $this->makeUser($this->mine);
        $otherClinic = Clinic::query()->withoutGlobalScopes()->where('university_id', $this->other->id)->firstOrFail();

        $this->actingAs($user)
            ->getJson(route('attendance.dates', ['clinic' => $otherClinic->id]))
            ->assertNotFound();
    }

    public function test_creating_fills_university_from_authenticated_user(): void
    {
        $this->actingAs($this->makeUser($this->mine));

        $clinic = Clinic::query()->create(['name' => 'Nova clínica', 'active' => true]);

        $this->assertSame($this->mine->id, $clinic->university_id);
    }

    public function test_appointments_of_soft_deleted_patients_remain_visible(): void
    {
        $this->actingAs($this->makeUser($this->mine));

        $this->myAppointment->patient->delete();

        $this->assertSame([$this->myAppointment->id], Appointment::query()->pluck('id')->all());
    }

    public function test_without_authenticated_user_no_filter_is_applied(): void
    {
        Auth::logout();

        $this->assertSame(2, Clinic::query()->count());
        $this->assertSame(2, Appointment::query()->count());
    }

    private function makeUser(University $university): User
    {
        return User::factory()->create([
            'university_id' => $university->id,
            'password' => Hash::make('password'),
        ]);
    }

    private function makeAppointment(University $university): Appointment
    {
        $period = Period::query()->create([
            'university_id' => $university->id,
            'academic_year' => 5,
            'semester' => 1,
            'calendar_year' => (int) now()->year,
        ]);

        $clinic = Clinic::query()->create([
            'university_id' => $university->id,
            'name' => 'Clínica '.$university->id,
            'active' => true,
        ]);

        $slot = ScheduleSlot::query()->create([
            'university_id' => $university->id,
            'period_id' => $period->id,
            'clinic_id' => $clinic->id,
            'date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'available_slots' => 4,
        ]);

        $studentUser = $this->makeUser($university);

        $person = Person::query()->create([
            'university_id' => $university->id,
            'user_id' => $studentUser->id,
            'name' => 'Aluno '.$university->id,
        ]);

        $student = Student::query()->create([
            'university_id' => $university->id,
            'user_id' => $studentUser->id,
            'person_id' => $person->id,
            'registration' => fake()->unique()->numerify('RA######'),
        ]);

        $patient = Patient::query()->create([
            'university_id' => $university->id,
            'name' => 'Paciente '.$university->id,
            'patient_type' => 'adult',
            'code' => 'A-'.fake()->unique()->numerify('####'),
            'status' => Patient::STATUS_ATIVO,
        ]);

        $enrollment = ScheduleEnrollment::query()->create([
            'schedule_slot_id' => $slot->id,
            'student_id' => $student->id,
            'status' => ScheduleEnrollment::STATUS_ACTIVE,
        ]);

        return Appointment::query()->create([
            'schedule_enrollment_id' => $enrollment->id,
            'patient_id' => $patient->id,
            'student_id' => $student->id,
            'scheduled_start_at' => now()->addHour(),
            'scheduled_end_at' => now()->addHours(2),
            'status' => Appointment::STATUS_SCHEDULED,
        ]);
    }
}
