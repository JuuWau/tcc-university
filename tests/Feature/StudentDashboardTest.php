<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\PatientStudent;
use App\Models\Period;
use App\Models\Permission;
use App\Models\Person;
use App\Models\Role;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\Specialty;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-10-12 10:00:00', config('app.timezone')));
    }

    public function test_student_dashboard_is_empty_when_there_are_no_appointments(): void
    {
        [$user] = $this->makeStudent();

        $this->actingAs($user)
            ->getJson(route('dashboard.student.data'))
            ->assertOk()
            ->assertJsonPath('data.summary.upcoming_clinic_days', 0)
            ->assertJsonPath('data.summary.upcoming_appointments', 0)
            ->assertJsonPath('data.summary.patients', 0)
            ->assertJsonPath('data.summary.completed_appointments', 0)
            ->assertJsonPath('data.schedule', []);
    }

    public function test_student_dashboard_groups_same_day_appointments_and_ignores_canceled(): void
    {
        [$user, $student, $university] = $this->makeStudent();
        $patient = $this->makePatient($university, $student);
        $otherPatient = $this->makePatient($university, $student, 'Paciente Dois', 'P002');

        $clinicA = $this->makeClinic($university, 'Clínica A', 'Endodontia');
        $clinicB = $this->makeClinic($university, 'Clínica B', 'Periodontia');

        $this->makeAppointment(
            $university,
            $student,
            $patient,
            $clinicA,
            now()->addDay()->setTime(8, 0),
            Appointment::STATUS_SCHEDULED,
        );
        $this->makeAppointment(
            $university,
            $student,
            $otherPatient,
            $clinicB,
            now()->addDay()->setTime(10, 0),
            Appointment::STATUS_CONFIRMED,
        );
        $this->makeAppointment(
            $university,
            $student,
            $patient,
            $clinicA,
            now()->addDays(2)->setTime(9, 0),
            Appointment::STATUS_CANCELED,
        );
        $this->makeAppointment(
            $university,
            $student,
            $patient,
            $clinicA,
            now()->subDays(3)->setTime(9, 0),
            Appointment::STATUS_COMPLETED,
        );

        $response = $this->actingAs($user)
            ->getJson(route('dashboard.student.data'))
            ->assertOk();

        $response
            ->assertJsonPath('data.summary.upcoming_clinic_days', 1)
            ->assertJsonPath('data.summary.upcoming_appointments', 2)
            ->assertJsonPath('data.summary.patients', 2)
            ->assertJsonPath('data.summary.completed_appointments', 1);

        $this->assertCount(1, $response->json('data.schedule'));
        $this->assertSame(2, $response->json('data.schedule.0.appointments_count'));
        $this->assertCount(2, $response->json('data.schedule.0.clinics'));
        $this->assertSame(
            now()->addDay()->toDateString(),
            $response->json('data.schedule.0.date'),
        );
    }

    public function test_clinical_schedule_shows_todays_scheduled_appointment_after_its_time(): void
    {
        [$user, $student, $university] = $this->makeStudent();
        $patient = $this->makePatient($university, $student);
        $clinic = $this->makeClinic($university);

        $earlierToday = $this->makeAppointment(
            $university, $student, $patient, $clinic,
            today()->setTime(8, 0), Appointment::STATUS_SCHEDULED,
        );
        $laterToday = $this->makeAppointment(
            $university, $student, $patient, $clinic,
            today()->setTime(11, 0), Appointment::STATUS_SCHEDULED,
        );
        $this->makeAppointment(
            $university, $student, $patient, $clinic,
            today()->subDay()->setTime(8, 0), Appointment::STATUS_SCHEDULED,
        );

        $this->actingAs($user)
            ->getJson(route('dashboard.student.data'))
            ->assertOk()
            ->assertJsonPath('data.summary.upcoming_appointments', 1)
            ->assertJsonCount(1, 'data.schedule')
            ->assertJsonPath('data.schedule.0.appointments_count', 2)
            ->assertJsonCount(2, 'data.schedule.0.appointments')
            ->assertJsonPath('data.schedule.0.appointments.0.id', $earlierToday->id)
            ->assertJsonPath('data.schedule.0.appointments.0.patient', $patient->name)
            ->assertJsonPath('data.schedule.0.appointments.0.status', Appointment::STATUS_SCHEDULED)
            ->assertJsonPath('data.schedule.0.appointments.1.id', $laterToday->id);

        $this->getJson(route('dashboard.student.appointments'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $laterToday->id);
    }

    public function test_student_dashboard_respects_the_30_day_window_and_chronological_order(): void
    {
        [$user, $student, $university] = $this->makeStudent();
        $patient = $this->makePatient($university, $student);
        $clinic = $this->makeClinic($university);

        $later = $this->makeAppointment(
            $university,
            $student,
            $patient,
            $clinic,
            now()->addDays(10)->setTime(14, 0),
            Appointment::STATUS_SCHEDULED,
        );
        $sooner = $this->makeAppointment(
            $university,
            $student,
            $patient,
            $clinic,
            now()->addDays(2)->setTime(8, 0),
            Appointment::STATUS_WAITING,
        );
        $this->makeAppointment(
            $university,
            $student,
            $patient,
            $clinic,
            now()->addDays(30)->endOfDay()->addMinute(),
            Appointment::STATUS_SCHEDULED,
        );

        $this->actingAs($user)
            ->getJson(route('dashboard.student.data'))
            ->assertOk()
            ->assertJsonPath('data.summary.upcoming_appointments', 2)
            ->assertJsonPath('data.schedule.0.date', $sooner->scheduled_start_at->toDateString())
            ->assertJsonPath('data.schedule.1.date', $later->scheduled_start_at->toDateString());

        $this->actingAs($user)
            ->getJson(route('dashboard.student.appointments'))
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.id', $sooner->id)
            ->assertJsonPath('data.1.id', $later->id);
    }

    public function test_student_cannot_see_other_students_appointments_or_patients(): void
    {
        [$user, $student, $university] = $this->makeStudent();
        [, $otherStudent] = $this->makeStudent($university, 'outro@teste.com', 'REG00002');

        $ownPatient = $this->makePatient($university, $student, 'Meu Paciente', 'P001');
        $otherPatient = $this->makePatient($university, $otherStudent, 'Outro Paciente', 'P002');
        $clinic = $this->makeClinic($university);

        $this->makeAppointment(
            $university,
            $student,
            $ownPatient,
            $clinic,
            now()->addDay()->setTime(8, 0),
            Appointment::STATUS_SCHEDULED,
        );
        $this->makeAppointment(
            $university,
            $otherStudent,
            $otherPatient,
            $clinic,
            now()->addDay()->setTime(9, 0),
            Appointment::STATUS_SCHEDULED,
        );

        $this->actingAs($user)
            ->getJson(route('dashboard.student.data'))
            ->assertOk()
            ->assertJsonPath('data.summary.upcoming_appointments', 1)
            ->assertJsonPath('data.summary.patients', 1);

        $this->actingAs($user)
            ->getJson(route('dashboard.student.patients'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Meu Paciente');

        $this->actingAs($user)
            ->getJson(route('dashboard.student.appointments'))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.patient', 'Meu Paciente');
    }

    public function test_non_students_cannot_access_the_student_dashboard(): void
    {
        $university = University::factory()->create();
        $this->ensureRoles();

        $user = User::factory()->create([
            'university_id' => $university->id,
        ]);
        $user->assignRole(Role::find(Role::ADMIN));

        $this->actingAs($user)
            ->getJson(route('dashboard.student.data'))
            ->assertForbidden();

        $this->actingAs($user)
            ->getJson(route('dashboard.student.appointments'))
            ->assertForbidden();

        $this->actingAs($user)
            ->getJson(route('dashboard.student.patients'))
            ->assertForbidden();
    }

    /**
     * @return array{0: User, 1: Student, 2: University}
     */
    private function makeStudent(
        ?University $university = null,
        string $email = 'aluno@teste.com',
        string $registration = 'REG00001',
    ): array {
        $university ??= University::factory()->create();
        $this->ensureRoles();

        $user = User::factory()->create([
            'email' => $email,
            'university_id' => $university->id,
        ]);
        $user->assignRole(Role::find(Role::STUDENT));

        $person = Person::query()->create([
            'user_id' => $user->id,
            'university_id' => $university->id,
            'name' => 'Aluno Teste',
            'cpf' => substr(md5($email), 0, 11),
        ]);

        $student = Student::query()->create([
            'user_id' => $user->id,
            'person_id' => $person->id,
            'university_id' => $university->id,
            'registration' => $registration,
        ]);

        $user->refresh();
        $user->load('roles', 'student');

        return [$user, $student, $university];
    }

    private function makePatient(
        University $university,
        Student $student,
        string $name = 'Paciente Um',
        string $code = 'P001',
    ): Patient {
        $patient = Patient::query()->create([
            'university_id' => $university->id,
            'name' => $name,
            'code' => $code,
            'patient_type' => 'particular',
            'status' => Patient::STATUS_ATIVO,
        ]);

        PatientStudent::query()->create([
            'patient_id' => $patient->id,
            'student_id' => $student->id,
        ]);

        return $patient;
    }

    private function makeClinic(
        University $university,
        string $name = 'Clínica Teste',
        ?string $specialtyName = null,
    ): Clinic {
        $clinic = Clinic::query()->create([
            'university_id' => $university->id,
            'name' => $name,
            'active' => true,
        ]);

        if ($specialtyName) {
            $specialty = Specialty::query()->create([
                'university_id' => $university->id,
                'name' => $specialtyName,
            ]);

            $clinic->specialties()->attach($specialty->id);
        }

        return $clinic;
    }

    private function makeAppointment(
        University $university,
        Student $student,
        Patient $patient,
        Clinic $clinic,
        Carbon $start,
        string $status,
    ): Appointment {
        $period = Period::query()->firstOrCreate(
            [
                'university_id' => $university->id,
                'academic_year' => 4,
                'semester' => 1,
                'calendar_year' => 2026,
            ],
        );

        $slot = ScheduleSlot::query()->create([
            'university_id' => $university->id,
            'period_id' => $period->id,
            'clinic_id' => $clinic->id,
            'date' => $start->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'available_slots' => 4,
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
            'scheduled_start_at' => $start,
            'scheduled_end_at' => $start->copy()->addHour(),
            'status' => $status,
        ]);
    }

    private function ensureRoles(): void
    {
        $studentRole = Role::unguarded(function () {
            return Role::query()->firstOrCreate(
                ['id' => Role::STUDENT],
                [
                    'name' => 'Student',
                    'slug' => 'student',
                    'guard_name' => 'web',
                ],
            );
        });

        Role::unguarded(function () {
            return Role::query()->firstOrCreate(
                ['id' => Role::ADMIN],
                [
                    'name' => 'Admin',
                    'slug' => 'admin',
                    'guard_name' => 'web',
                ],
            );
        });

        $permission = Permission::query()->firstOrCreate([
            'name' => 'patients.personal-page.view',
            'guard_name' => 'web',
        ]);

        $studentRole->givePermissionTo($permission);
    }
}
