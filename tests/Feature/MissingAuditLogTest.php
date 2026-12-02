<?php

namespace Tests\Feature;

use App\Constants\ActivityActions;
use App\Constants\ActivityModules;
use App\Models\ActivityLog;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Period;
use App\Models\Person;
use App\Models\PrePatient;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use App\Services\AppointmentService;
use App\Services\PatientService;
use App\Services\PrePatientService;
use App\Services\ReceptionistDashboardService;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MissingAuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_pre_patient_creation_and_patient_deletion_are_audited(): void
    {
        $university = University::factory()->create();
        $user = User::factory()->create([
            'university_id' => $university->id,
        ]);

        $this->actingAs($user);

        $prePatient = app(PrePatientService::class)->create([
            'name' => 'Ana Pré',
            'biological_sex' => 'feminino',
            'patient_type' => 'particular',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'module' => ActivityModules::PRE_PATIENTS,
            'action' => ActivityActions::CREATE,
            'model_type' => PrePatient::class,
            'model_id' => $prePatient->id,
        ]);

        $patient = Patient::query()->create([
            'university_id' => $university->id,
            'name' => 'Ana Paciente',
            'code' => 'P900',
            'patient_type' => 'particular',
            'status' => Patient::STATUS_ATIVO,
        ]);

        app(PatientService::class)->destroy($patient->id, $university->id);

        $this->assertSoftDeleted($patient);

        $this->assertDatabaseHas('activity_logs', [
            'module' => ActivityModules::PATIENTS,
            'action' => ActivityActions::DELETE,
            'model_type' => Patient::class,
            'model_id' => $patient->id,
            'description' => "Excluiu o paciente 'P900 - Ana Paciente'.",
        ]);
    }

    public function test_patient_page_appointment_and_receptionist_status_are_audited(): void
    {
        $university = University::factory()->create();
        $user = User::factory()->create([
            'university_id' => $university->id,
        ]);
        $this->actingAs($user);

        $person = Person::query()->create([
            'user_id' => $user->id,
            'university_id' => $university->id,
            'name' => 'Aluno Teste',
            'cpf' => '12345678901',
        ]);

        $student = Student::query()->create([
            'user_id' => $user->id,
            'person_id' => $person->id,
            'university_id' => $university->id,
            'registration' => 'REG900',
        ]);

        $patient = Patient::query()->create([
            'university_id' => $university->id,
            'name' => 'Paciente Agenda',
            'code' => 'P901',
            'patient_type' => 'particular',
            'status' => Patient::STATUS_ATIVO,
        ]);

        $clinic = Clinic::query()->create([
            'university_id' => $university->id,
            'name' => 'Clínica Audit',
            'active' => true,
        ]);

        $period = Period::query()->create([
            'university_id' => $university->id,
            'academic_year' => 4,
            'semester' => 1,
            'calendar_year' => 2026,
        ]);

        $slot = ScheduleSlot::query()->create([
            'university_id' => $university->id,
            'period_id' => $period->id,
            'clinic_id' => $clinic->id,
            'date' => '2026-10-20',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'available_slots' => 4,
        ]);

        $enrollment = ScheduleEnrollment::query()->create([
            'schedule_slot_id' => $slot->id,
            'student_id' => $student->id,
            'status' => ScheduleEnrollment::STATUS_ACTIVE,
        ]);

        $appointment = app(AppointmentService::class)->createPatientAppointment($patient->id, [
            'schedule_enrollment_id' => $enrollment->id,
            'status' => Appointment::STATUS_SCHEDULED,
            'scheduled_start_at' => '2026-10-20 09:00:00',
            'scheduled_end_at' => '2026-10-20 10:00:00',
        ]);

        $this->assertTrue(
            ActivityLog::query()
                ->where('module', ActivityModules::APPOINTMENTS)
                ->where('action', ActivityActions::CREATE)
                ->where('model_id', $appointment->id)
                ->exists()
        );

        app(ReceptionistDashboardService::class)->updateAppointmentStatus(
            $appointment,
            Appointment::STATUS_CONFIRMED,
        );

        $this->assertTrue(
            ActivityLog::query()
                ->where('module', ActivityModules::APPOINTMENTS)
                ->where('action', ActivityActions::UPDATE)
                ->where('model_id', $appointment->id)
                ->where('description', "Atualizou o status do agendamento do paciente 'P901 - Paciente Agenda'.")
                ->exists()
        );
    }

    public function test_resending_a_user_invite_is_audited(): void
    {
        $university = University::factory()->create();
        $user = User::factory()->create([
            'university_id' => $university->id,
        ]);

        Person::query()->create([
            'user_id' => $user->id,
            'university_id' => $university->id,
            'name' => 'Usuário Convite',
            'cpf' => '10987654321',
        ]);

        $this->actingAs($user);

        app(UserService::class)->resendInvite($user->id);

        $this->assertDatabaseHas('activity_logs', [
            'module' => ActivityModules::USERS,
            'action' => ActivityActions::UPDATE,
            'model_type' => User::class,
            'model_id' => $user->id,
            'description' => "Reenviou o convite do usuário 'Usuário Convite'.",
        ]);
    }
}
