<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Period;
use App\Models\Person;
use App\Models\Procedure;
use App\Models\Role;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\Specialty;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StudentAppointmentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-10-12 10:00:00', config('app.timezone')));

        Role::unguarded(function () {
            foreach ([
                Role::ADMIN => ['Admin', 'admin'],
                Role::STUDENT => ['Student', 'student'],
                Role::RECEPTIONIST => ['Recepção', 'recepcionist'],
                Role::PROFESSOR => ['Professor', 'professor'],
            ] as $id => [$name, $slug]) {
                Role::query()->create([
                    'id' => $id,
                    'name' => $name,
                    'slug' => $slug,
                    'guard_name' => 'web',
                ]);
            }
        });

        $this->seed(PermissionSeeder::class);
    }

    public function test_student_page_lists_past_appointments_with_clinic_period_and_appointment_data(): void
    {
        [$user, $student, $university] = $this->makeStudent();
        $patient = $this->makePatient($university, 'Paciente Um', 'P001');
        $clinic = $this->makeClinic($university, 'Clínica de Endodontia');
        $procedure = $this->makeProcedure($university, 'Restauração');

        $past = $this->makeAppointment(
            $university,
            $student,
            $patient,
            $clinic,
            now()->subDays(2)->setTime(9, 0),
            Appointment::STATUS_COMPLETED,
            $procedure,
        );
        $upcoming = $this->makeAppointment(
            $university,
            $student,
            $patient,
            $clinic,
            now()->addDay()->setTime(14, 30),
            Appointment::STATUS_SCHEDULED,
        );

        [, $otherStudent] = $this->makeStudent($university, 'outro@teste.com', 'REG00002');
        $this->makeAppointment(
            $university,
            $otherStudent,
            $this->makePatient($university, 'Outro Paciente', 'P002'),
            $clinic,
            now()->subDay()->setTime(8, 0),
            Appointment::STATUS_COMPLETED,
        );

        $this->actingAs($user)
            ->getJson(route('students.appointments', $student))
            ->assertOk()
            ->assertJsonCount(1, 'upcoming')
            ->assertJsonCount(1, 'completed')
            ->assertJsonPath('upcoming.0.id', $upcoming->id)
            ->assertJsonPath('upcoming.0.date', '13/10/2026')
            ->assertJsonPath('upcoming.0.start_time', '14:30')
            ->assertJsonPath('upcoming.0.end_time', '15:30')
            ->assertJsonPath('upcoming.0.status', Appointment::STATUS_SCHEDULED)
            ->assertJsonPath('upcoming.0.clinic.name', 'Clínica de Endodontia')
            ->assertJsonPath('upcoming.0.period.name', '4º ano 1º semestre de 2026')
            ->assertJsonPath('upcoming.0.patient.name', 'Paciente Um')
            ->assertJsonPath('completed.0.id', $past->id)
            ->assertJsonPath('completed.0.date', '10/10/2026')
            ->assertJsonPath('completed.0.start_time', '09:00')
            ->assertJsonPath('completed.0.end_time', '10:00')
            ->assertJsonPath('completed.0.status', Appointment::STATUS_COMPLETED)
            ->assertJsonPath('completed.0.clinic.name', 'Clínica de Endodontia')
            ->assertJsonPath('completed.0.period.name', '4º ano 1º semestre de 2026')
            ->assertJsonPath('completed.0.patient.name', 'Paciente Um')
            ->assertJsonPath('completed.0.procedure.name', 'Restauração')
            ->assertJsonPath('completed.0.responsibles.0.name', 'Prof. Responsável');
    }

    public function test_upcoming_and_completed_appointments_are_paginated_independently(): void
    {
        [$user, $student, $university] = $this->makeStudent();
        $patient = $this->makePatient($university, 'Paciente Um', 'P001');
        $clinic = $this->makeClinic($university, 'Clínica de Endodontia');
        $future = now()->addDay();
        $past = now()->subDay();

        $firstUpcoming = $this->makeAppointment($university, $student, $patient, $clinic, $future, Appointment::STATUS_SCHEDULED);
        $secondUpcoming = $this->makeAppointment($university, $student, $patient, $clinic, $future, Appointment::STATUS_CONFIRMED);
        $olderCompleted = $this->makeAppointment($university, $student, $patient, $clinic, $past, Appointment::STATUS_COMPLETED);
        $newerCompleted = $this->makeAppointment($university, $student, $patient, $clinic, $past, Appointment::STATUS_COMPLETED);

        $params = ['student' => $student, 'per_page' => 1];

        $this->actingAs($user)
            ->getJson(route('students.appointments', $params))
            ->assertOk()
            ->assertJsonCount(1, 'upcoming')
            ->assertJsonCount(1, 'completed')
            ->assertJsonPath('upcoming.0.id', $firstUpcoming->id)
            ->assertJsonPath('completed.0.id', $newerCompleted->id)
            ->assertJsonPath('meta.upcoming', ['current_page' => 1, 'from' => 1, 'last_page' => 2, 'to' => 1, 'total' => 2])
            ->assertJsonPath('meta.completed', ['current_page' => 1, 'from' => 1, 'last_page' => 2, 'to' => 1, 'total' => 2]);

        $this->getJson(route('students.appointments', $params + ['section' => 'upcoming', 'page' => 2]))
            ->assertOk()
            ->assertJsonCount(1, 'upcoming')
            ->assertJsonPath('upcoming.0.id', $secondUpcoming->id)
            ->assertJsonPath('meta.upcoming', ['current_page' => 2, 'from' => 2, 'last_page' => 2, 'to' => 2, 'total' => 2])
            ->assertJsonMissingPath('completed');

        $this->getJson(route('students.appointments', $params + ['section' => 'completed', 'page' => 2]))
            ->assertOk()
            ->assertJsonCount(1, 'completed')
            ->assertJsonPath('completed.0.id', $olderCompleted->id)
            ->assertJsonPath('meta.completed', ['current_page' => 2, 'from' => 2, 'last_page' => 2, 'to' => 2, 'total' => 2])
            ->assertJsonMissingPath('upcoming');
    }

    public function test_student_appointments_reject_invalid_pagination_filters(): void
    {
        [$user, $student] = $this->makeStudent();

        $this->actingAs($user)
            ->getJson(route('students.appointments', [
                'student' => $student,
                'section' => 'unknown',
                'page' => 0,
                'per_page' => 51,
            ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['section', 'page', 'per_page']);
    }

    public function test_student_cannot_view_another_students_appointments(): void
    {
        [$user, , $university] = $this->makeStudent();
        [, $otherStudent] = $this->makeStudent($university, 'outro@teste.com', 'REG00002');

        $this->actingAs($user)
            ->getJson(route('students.appointments', $otherStudent))
            ->assertForbidden();
    }

    public function test_professor_can_view_student_appointments(): void
    {
        $university = University::factory()->create();
        [, $student] = $this->makeStudent($university);
        $professor = User::factory()->create([
            'university_id' => $university->id,
        ]);
        $professor->assignRole(Role::find(Role::PROFESSOR));

        $this->actingAs($professor)
            ->getJson(route('students.appointments', $student))
            ->assertOk()
            ->assertJsonPath('upcoming', [])
            ->assertJsonPath('completed', []);
    }

    public function test_guest_cannot_view_student_appointments(): void
    {
        $university = University::factory()->create();
        [, $student] = $this->makeStudent($university);

        $this->getJson(route('students.appointments', $student))
            ->assertUnauthorized();
    }

    public function test_appointment_confirmation_only_lists_the_students_current_period(): void
    {
        [$user, $student, $university] = $this->makeStudent();
        $patient = $this->makePatient($university, 'Paciente Um', 'P001');
        $clinic = $this->makeClinic($university, 'Clínica Atual');
        $previousClinic = $this->makeClinic($university, 'Clínica Anterior');
        $current = Period::query()->create([
            'university_id' => $university->id,
            'academic_year' => 4,
            'semester' => 1,
            'calendar_year' => 2026,
        ]);
        $previous = Period::query()->create([
            'university_id' => $university->id,
            'academic_year' => 3,
            'semester' => 2,
            'calendar_year' => 2025,
        ]);
        $student->periods()->attach($current->id, ['is_current' => true, 'started_at' => now()->subWeek()]);
        $student->periods()->attach($previous->id, [
            'is_current' => false,
            'started_at' => now()->subYear(),
            'ended_at' => now()->subWeek(),
        ]);
        $currentAppointment = $this->makeAppointment(
            $university, $student, $patient, $clinic, now(), Appointment::STATUS_SCHEDULED, period: $current,
        );
        $previousAppointment = $this->makeAppointment(
            $university, $student, $patient, $previousClinic, now(), Appointment::STATUS_SCHEDULED, period: $previous,
        );

        $this->actingAs($user)->withoutVite();

        $this->get('/appointments-confirmation')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('periods', [['id' => $current->id, 'label' => $current->label]])
                ->where('clinics', [['id' => $clinic->id, 'label' => $clinic->name]])
                ->has('appointments.data', 1)
                ->where('appointments.data.0.id', $currentAppointment->id));

        $this->getJson('/appointments-confirmation/list')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $currentAppointment->id);
        $this->getJson("/appointments-confirmation/list?period_id={$current->id}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $currentAppointment->id);
        $this->getJson("/appointments-confirmation/list?period_id={$previous->id}")
            ->assertOk()->assertJsonCount(0, 'data');

        $student->periods()->updateExistingPivot($current->id, ['ended_at' => now()]);
        $this->actingAs($user->fresh())
            ->get('/appointments-confirmation')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('periods', [])->has('appointments.data', 0));
        $this->getJson('/appointments-confirmation/list')
            ->assertOk()->assertJsonCount(0, 'data');

        $receptionist = User::factory()->create(['university_id' => $university->id]);
        $receptionist->assignRole(Role::find(Role::RECEPTIONIST));
        $this->actingAs($receptionist)
            ->get('/appointments-confirmation')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('periods', 2));
        $this->getJson("/appointments-confirmation/list?period_id={$previous->id}")
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $previousAppointment->id);
    }

    public function test_booking_clinics_are_limited_to_active_enrollments_in_the_students_current_period(): void
    {
        [$user, $student, $university] = $this->makeStudent();
        $current = Period::query()->create(['university_id' => $university->id, 'academic_year' => 4, 'semester' => 1, 'calendar_year' => 2026]);
        $previous = Period::query()->create(['university_id' => $university->id, 'academic_year' => 3, 'semester' => 2, 'calendar_year' => 2025]);
        $student->periods()->attach($current->id, ['is_current' => true, 'started_at' => now()]);
        $clinics = collect(['Atual', 'Cancelada', 'Anterior', 'Sem matrícula'])->map(fn ($name) => $this->makeClinic($university, $name));

        foreach ([[$current, 'active'], [$current, 'canceled'], [$previous, 'active']] as $index => [$period, $status]) {
            $slot = ScheduleSlot::query()->create([
                'university_id' => $university->id, 'clinic_id' => $clinics[$index]->id, 'period_id' => $period->id,
                'date' => now()->toDateString(), 'start_time' => '08:00:00', 'end_time' => '12:00:00', 'available_slots' => 4,
            ]);
            ScheduleEnrollment::query()->create(['schedule_slot_id' => $slot->id, 'student_id' => $student->id, 'status' => $status]);
        }

        $user->givePermissionTo('patients.personal-page.viewAppointments');
        $this->actingAs($user)->getJson(route('patients.scheduleClinicOptions'))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.value', $clinics[0]->id);

        $student->periods()->updateExistingPivot($current->id, ['is_current' => false]);
        $this->getJson(route('patients.scheduleClinicOptions'))->assertOk()->assertJsonCount(0, 'data');

        $user->removeRole(Role::find(Role::STUDENT));
        $this->getJson(route('patients.scheduleClinicOptions'))->assertOk()->assertJsonCount(4, 'data');
    }

    public function test_booking_periods_are_limited_to_the_students_current_period(): void
    {
        [$user, $student, $university] = $this->makeStudent();
        $clinic = $this->makeClinic($university, 'Clínica');
        $current = Period::query()->create(['university_id' => $university->id, 'academic_year' => 4, 'semester' => 1, 'calendar_year' => 2026]);
        $previous = Period::query()->create(['university_id' => $university->id, 'academic_year' => 3, 'semester' => 2, 'calendar_year' => 2025]);
        $student->periods()->attach($current->id, ['is_current' => true, 'started_at' => now()]);

        foreach ([$current, $previous] as $period) {
            ScheduleSlot::query()->create([
                'university_id' => $university->id, 'clinic_id' => $clinic->id, 'period_id' => $period->id,
                'date' => now()->toDateString(), 'start_time' => '08:00:00', 'end_time' => '12:00:00', 'available_slots' => 4,
            ]);
        }

        $user->givePermissionTo('patients.personal-page.viewAppointments');
        $this->actingAs($user)->getJson(route('patients.getClinicPeriods', $clinic))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.value', $current->id);

        $student->periods()->updateExistingPivot($current->id, ['is_current' => false]);
        $this->getJson(route('patients.getClinicPeriods', $clinic))->assertOk()->assertJsonCount(0, 'data');

        $user->removeRole(Role::find(Role::STUDENT));
        $this->getJson(route('patients.getClinicPeriods', $clinic))->assertOk()->assertJsonCount(2, 'data');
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

        return [$user, $student, $university];
    }

    private function makePatient(University $university, string $name, string $code): Patient
    {
        return Patient::query()->create([
            'university_id' => $university->id,
            'name' => $name,
            'code' => $code,
            'patient_type' => 'particular',
            'status' => Patient::STATUS_ATIVO,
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

    private function makeProcedure(University $university, string $name): Procedure
    {
        $specialty = Specialty::query()->create([
            'university_id' => $university->id,
            'name' => 'Endodontia',
        ]);

        return Procedure::query()->create([
            'university_id' => $university->id,
            'specialty_id' => $specialty->id,
            'name' => $name,
        ]);
    }

    private function makeAppointment(
        University $university,
        Student $student,
        Patient $patient,
        Clinic $clinic,
        Carbon $start,
        string $status,
        ?Procedure $procedure = null,
        ?Period $period = null,
    ): Appointment {
        $period ??= Period::query()->firstOrCreate([
            'university_id' => $university->id,
            'academic_year' => 4,
            'semester' => 1,
            'calendar_year' => 2026,
        ]);

        $slot = ScheduleSlot::query()->create([
            'university_id' => $university->id,
            'period_id' => $period->id,
            'clinic_id' => $clinic->id,
            'date' => $start->toDateString(),
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'available_slots' => 4,
        ]);

        $responsible = User::factory()->create([
            'university_id' => $university->id,
            'email' => 'responsavel-'.$slot->id.'@teste.com',
        ]);

        Person::query()->create([
            'user_id' => $responsible->id,
            'university_id' => $university->id,
            'name' => 'Prof. Responsável',
            'cpf' => str_pad((string) $slot->id, 11, '0', STR_PAD_LEFT),
        ]);

        $slot->responsibles()->attach($responsible->id);

        $enrollment = ScheduleEnrollment::query()->create([
            'schedule_slot_id' => $slot->id,
            'student_id' => $student->id,
            'status' => ScheduleEnrollment::STATUS_ACTIVE,
        ]);

        return Appointment::query()->create([
            'schedule_enrollment_id' => $enrollment->id,
            'patient_id' => $patient->id,
            'student_id' => $student->id,
            'procedure_id' => $procedure?->id,
            'scheduled_start_at' => $start,
            'scheduled_end_at' => $start->copy()->addHour(),
            'status' => $status,
        ]);
    }
}
