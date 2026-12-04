<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Period;
use App\Models\Permission;
use App\Models\Person;
use App\Models\Role;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfessorDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_professor_dashboard_data(): void
    {
        $this->getJson(route('dashboard.professor.data'))
            ->assertUnauthorized();
    }

    public function test_non_professor_cannot_access_professor_dashboard_data(): void
    {
        $university = University::factory()->create();
        $user = $this->makeUser($university);

        $this->actingAs($user)
            ->getJson(route('dashboard.professor.data'))
            ->assertForbidden();
    }

    public function test_professor_without_sessions_receives_empty_dashboard(): void
    {
        [$professor] = $this->makeProfessor();

        $this->actingAs($professor)
            ->getJson(route('dashboard.professor.data'))
            ->assertOk()
            ->assertJsonPath('data.summary.clinics_today', 0)
            ->assertJsonPath('data.summary.appointments_today', 0)
            ->assertJsonPath('data.today_sessions', [])
            ->assertJsonPath('data.can_open_attendance', true);

        $this->getJson(route('dashboard.professor.upcoming-sessions'))
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('meta.total', 0);
    }

    public function test_professor_dashboard_counts_distinct_sessions_and_excludes_canceled_appointments(): void
    {
        [$professor, $university] = $this->makeProfessor();
        $period = $this->makePeriod($university);
        $clinic = $this->makeClinic($university, 'Clínica Endodontia');

        $morning = $this->makeSlot($university, $period, $clinic, today()->toDateString(), '08:00:00', '12:00:00');
        $afternoon = $this->makeSlot($university, $period, $clinic, today()->toDateString(), '14:00:00', '18:00:00');
        $otherProfessorSlot = $this->makeSlot($university, $period, $clinic, today()->toDateString(), '18:00:00', '20:00:00');
        $upcoming = $this->makeSlot($university, $period, $clinic, today()->addDay()->toDateString(), '08:00:00', '12:00:00');

        $morning->responsibles()->attach($professor->id);
        $afternoon->responsibles()->attach($professor->id);
        $upcoming->responsibles()->attach($professor->id);

        $studentA = $this->makeStudent($university, 'Aluno A');
        $studentB = $this->makeStudent($university, 'Aluno B');
        $patientA = $this->makePatient($university, 'Paciente A');
        $patientB = $this->makePatient($university, 'Paciente B');
        $patientC = $this->makePatient($university, 'Paciente C');

        $enrollmentA = $this->makeEnrollment($morning, $studentA);
        $enrollmentB = $this->makeEnrollment($afternoon, $studentB);

        $this->makeAppointment($enrollmentA, $patientA, $studentA, 'scheduled', today()->setTime(8, 0));
        $this->makeAppointment($enrollmentA, $patientB, $studentA, 'canceled', today()->setTime(8, 30));
        $this->makeAppointment($enrollmentB, $patientC, $studentB, 'confirmed', today()->setTime(14, 0));

        $response = $this->actingAs($professor)
            ->getJson(route('dashboard.professor.data'));

        $response
            ->assertOk()
            ->assertJsonPath('data.summary.clinics_today', 2)
            ->assertJsonPath('data.summary.appointments_today', 2)
            ->assertJsonCount(2, 'data.today_sessions')
            ->assertJsonPath('data.today_sessions.0.clinic', 'Clínica Endodontia')
            ->assertJsonPath('data.today_sessions.0.start_time', '08:00')
            ->assertJsonPath('data.today_sessions.0.appointments_count', 1)
            ->assertJsonPath('data.today_sessions.0.students_count', 1)
            ->assertJsonPath('data.today_sessions.1.appointments_count', 1);

        $todaySessionIds = collect($response->json('data.today_sessions'))->pluck('id');

        $this->assertTrue($todaySessionIds->contains($morning->id));
        $this->assertTrue($todaySessionIds->contains($afternoon->id));
        $this->assertFalse($todaySessionIds->contains($otherProfessorSlot->id));

        $this->getJson(route('dashboard.professor.session.appointments', ['slot' => $morning, 'per_page' => 1]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.patient', "({$patientA->code}) Paciente A")
            ->assertJsonPath('data.0.student', "({$studentA->registration}) Aluno A");

        $this->getJson(route('dashboard.professor.session.appointments', ['slot' => $afternoon]))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.patient', "({$patientC->code}) Paciente C");

        $this->getJson(route('dashboard.professor.session.appointments', ['slot' => $otherProfessorSlot]))
            ->assertNotFound();

        $this->getJson(route('dashboard.professor.upcoming-sessions'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $upcoming->id);
    }

    /**
     * @return array{0: User, 1: University}
     */
    private function makeProfessor(): array
    {
        $university = University::factory()->create();
        $user = $this->makeUser($university);

        Role::unguarded(function () {
            Role::query()->create([
                'id' => Role::PROFESSOR,
                'name' => 'Professor',
                'slug' => 'professor',
                'guard_name' => 'web',
            ]);
        });

        Permission::findOrCreate('attendance.view', 'web');
        $user->assignRole('Professor');
        $user->givePermissionTo('attendance.view');

        return [$user, $university];
    }

    private function makeUser(University $university): User
    {
        return User::factory()->create([
            'university_id' => $university->id,
            'password' => Hash::make('password'),
        ]);
    }

    private function makePeriod(University $university): Period
    {
        return Period::query()->create([
            'university_id' => $university->id,
            'academic_year' => 5,
            'semester' => 1,
            'calendar_year' => (int) now()->year,
        ]);
    }

    private function makeClinic(University $university, string $name): Clinic
    {
        return Clinic::query()->create([
            'university_id' => $university->id,
            'name' => $name,
            'active' => true,
        ]);
    }

    private function makeSlot(
        University $university,
        Period $period,
        Clinic $clinic,
        string $date,
        string $startTime,
        string $endTime,
    ): ScheduleSlot {
        return ScheduleSlot::query()->create([
            'university_id' => $university->id,
            'period_id' => $period->id,
            'clinic_id' => $clinic->id,
            'date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'available_slots' => 4,
        ]);
    }

    private function makeStudent(University $university, string $name): Student
    {
        $user = $this->makeUser($university);

        $person = Person::query()->create([
            'university_id' => $university->id,
            'user_id' => $user->id,
            'name' => $name,
        ]);

        return Student::query()->create([
            'university_id' => $university->id,
            'user_id' => $user->id,
            'person_id' => $person->id,
            'registration' => fake()->unique()->numerify('RA######'),
        ]);
    }

    private function makePatient(University $university, string $name): Patient
    {
        return Patient::query()->create([
            'university_id' => $university->id,
            'name' => $name,
            'patient_type' => 'adult',
            'code' => 'A-'.fake()->unique()->numerify('####'),
            'status' => Patient::STATUS_ATIVO,
        ]);
    }

    private function makeEnrollment(ScheduleSlot $slot, Student $student): ScheduleEnrollment
    {
        return ScheduleEnrollment::query()->create([
            'schedule_slot_id' => $slot->id,
            'student_id' => $student->id,
            'status' => ScheduleEnrollment::STATUS_ACTIVE,
        ]);
    }

    private function makeAppointment(
        ScheduleEnrollment $enrollment,
        Patient $patient,
        Student $student,
        string $status,
        DateTimeInterface $start,
    ): Appointment {
        $startAt = Carbon::parse($start);
        $endAt = $startAt->copy()->addMinutes(30);

        return Appointment::query()->create([
            'schedule_enrollment_id' => $enrollment->id,
            'patient_id' => $patient->id,
            'student_id' => $student->id,
            'scheduled_start_at' => $startAt,
            'scheduled_end_at' => $endAt,
            'status' => $status,
        ]);
    }
}
