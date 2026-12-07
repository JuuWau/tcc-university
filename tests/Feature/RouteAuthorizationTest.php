<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\ClinicWaitingList;
use App\Models\Patient;
use App\Models\Period;
use App\Models\Permission;
use App\Models\Person;
use App\Models\PrePatient;
use App\Models\Role;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RouteAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private University $university;

    protected function setUp(): void
    {
        parent::setUp();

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

        $this->university = University::factory()->create();
    }

    public function test_every_permission_required_by_routes_exists(): void
    {
        $missing = collect(app('router')->getRoutes()->getRoutes())
            ->flatMap(fn ($route) => $route->gatherMiddleware())
            ->filter(fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'permission:'))
            ->flatMap(fn ($middleware) => explode(',', substr($middleware, strlen('permission:'))))
            ->unique()
            ->reject(fn ($permission) => Permission::query()->where('name', $permission)->exists())
            ->values()
            ->all();

        $this->assertSame([], $missing);
    }

    public function test_student_cannot_list_users(): void
    {
        $this->actingAs($this->makeStudent()->user)
            ->getJson(route('users.table'))
            ->assertForbidden();
    }

    public function test_admin_can_list_users(): void
    {
        $this->actingAs($this->makeUser(Role::ADMIN))
            ->getJson(route('users.table'))
            ->assertOk();
    }

    public function test_student_can_paginate_their_patients_upcoming_and_past_schedules_independently(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $unassignedPatient = $this->makePatient(null);
        $enrollment = $this->makeEnrollment($student);
        $future = now()->addDays(3)->setTime(8, 0);
        $payload = $this->bookingPayload($enrollment, $patient) + ['student_id' => $student->id];

        $appointments = [];
        foreach ([
            Appointment::STATUS_SCHEDULED => $future,
            Appointment::STATUS_CONFIRMED => $future->copy()->addHour(),
            Appointment::STATUS_WAITING => $future->copy()->addHours(2),
            Appointment::STATUS_COMPLETED => $future->copy()->subWeek(),
        ] as $status => $start) {
            $appointments[$status] = $patient->appointments()->create([
                ...$payload,
                'status' => $status,
                'scheduled_start_at' => $start,
                'scheduled_end_at' => $start->copy()->addHour(),
            ]);
        }

        $params = ['patient' => $patient, 'per_page' => 1];
        $firstPage = ['current_page' => 1, 'from' => 1, 'last_page' => 2, 'to' => 1, 'total' => 2];
        $secondPage = ['current_page' => 2, 'from' => 2, 'last_page' => 2, 'to' => 2, 'total' => 2];

        $this->actingAs($student->user)
            ->getJson(route('patients.schedules', $params))
            ->assertOk()
            ->assertJsonCount(1, 'upcoming')
            ->assertJsonCount(1, 'completed')
            ->assertJsonPath('upcoming.0.id', $appointments[Appointment::STATUS_SCHEDULED]->id)
            ->assertJsonPath('upcoming.0.student.id', $student->id)
            ->assertJsonPath('completed.0.id', $appointments[Appointment::STATUS_WAITING]->id)
            ->assertJsonPath('meta.upcoming', $firstPage)
            ->assertJsonPath('meta.completed', $firstPage);

        $this->getJson(route('patients.schedules', $params + ['section' => 'upcoming', 'page' => 2]))
            ->assertOk()
            ->assertJsonPath('upcoming.0.id', $appointments[Appointment::STATUS_CONFIRMED]->id)
            ->assertJsonPath('meta.upcoming', $secondPage)
            ->assertJsonMissingPath('completed');

        $this->getJson(route('patients.schedules', $params + ['section' => 'completed', 'page' => 2]))
            ->assertOk()
            ->assertJsonPath('completed.0.id', $appointments[Appointment::STATUS_COMPLETED]->id)
            ->assertJsonPath('meta.completed', $secondPage)
            ->assertJsonMissingPath('upcoming');

        $this->getJson(route('patients.schedules', ['patient' => $unassignedPatient]))->assertForbidden();
        $this->getJson(route('patients.schedules', ['patient' => $patient, 'section' => 'invalid', 'page' => 0, 'per_page' => 51]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['section', 'page', 'per_page']);
    }

    public function test_student_cannot_change_schedule_slots(): void
    {
        $slot = $this->makeSlot();

        $this->actingAs($this->makeStudent()->user)
            ->deleteJson(route('schedules.slots.destroy', $slot))
            ->assertForbidden();

        $this->assertModelExists($slot);
    }

    public function test_dashboards_are_restricted_to_their_role(): void
    {
        $this->actingAs($this->makeUser(Role::RECEPTIONIST))
            ->getJson(route('admin.data'))
            ->assertForbidden();

        $this->actingAs($this->makeUser(Role::ADMIN))
            ->getJson(route('receptionist.data'))
            ->assertForbidden();
    }

    public function test_student_cannot_see_another_student_calendar(): void
    {
        $other = $this->makeStudent();

        $this->actingAs($this->makeStudent()->user)
            ->getJson(route('student-calendar.listByStudent', $other->id))
            ->assertForbidden();
    }

    public function test_student_cannot_book_on_another_student_calendar(): void
    {
        $other = $this->makeStudent();
        $enrollment = $this->makeEnrollment($other);
        $patient = $this->makePatient($other);

        $this->actingAs($this->makeStudent()->user)
            ->postJson(route('student-calendar.store', $other->id), $this->bookingPayload($enrollment, $patient))
            ->assertForbidden();
    }

    public function test_student_cannot_book_patient_of_another_student(): void
    {
        $student = $this->makeStudent();
        $enrollment = $this->makeEnrollment($student);
        $foreignPatient = $this->makePatient($this->makeStudent());

        $this->actingAs($student->user)
            ->postJson(route('student-calendar.store', $student->id), $this->bookingPayload($enrollment, $foreignPatient))
            ->assertForbidden();
    }

    public function test_student_can_book_own_patient_on_own_calendar(): void
    {
        $student = $this->makeStudent();
        $enrollment = $this->makeEnrollment($student);
        $patient = $this->makePatient($student);

        $this->actingAs($student->user)
            ->postJson(route('student-calendar.store', $student->id), $this->bookingPayload($enrollment, $patient))
            ->assertSuccessful();
    }

    public function test_student_calendar_uses_the_selected_clinic_when_two_schedules_share_the_date(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $otherEnrollment = $this->makeEnrollment($student);
        $enrollment = $this->makeEnrollment($student);
        $payload = $this->bookingPayload($enrollment, $patient);

        Appointment::query()->create([
            ...$this->bookingPayload($otherEnrollment, $patient),
            'student_id' => $student->id,
        ]);

        $this->actingAs($student->user);
        $storeUrl = route('student-calendar.store', $student);
        $appointmentId = $this->postJson($storeUrl, $payload)
            ->assertOk()
            ->assertJsonPath('data.schedule_enrollment_id', $enrollment->id)
            ->json('data.id');

        $this->getJson(route('student-calendar.listByStudent', [
            'student' => $student,
            'clinic_id' => $enrollment->slot->clinic_id,
            'date' => $enrollment->slot->date->toDateString(),
        ]))
            ->assertOk()
            ->assertJsonPath('slot.id', $enrollment->slot->id)
            ->assertJsonPath('slot.schedule_enrollment_id', $enrollment->id)
            ->assertJsonPath('schedule_enrollment_id', $enrollment->id)
            ->assertJsonCount(1, 'appointments')
            ->assertJsonPath('appointments.0.id', $appointmentId);

        $this->putJson(route('student-calendar.updateAppointment', $appointmentId), [
            ...$payload,
            'notes' => 'Consulta atualizada',
        ])->assertOk()
            ->assertJsonPath('data.schedule_enrollment_id', $enrollment->id);

        $this->postJson($storeUrl, $payload)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Já existe um agendamento neste horário.');
    }

    #[DataProvider('bookingCalendars')]
    public function test_student_must_book_at_least_24_hours_in_advance(string $routeName): void
    {
        $student = $this->makeStudent();
        $enrollment = $this->makeEnrollment($student);
        $patient = $this->makePatient($student);
        $payload = $this->bookingPayload($enrollment, $patient);
        $calendar = route($routeName, $routeName === 'student-calendar.store' ? $student : $patient);
        $deadline = Carbon::parse($payload['scheduled_start_at'])->subHours(24);

        $this->travelTo($deadline->copy()->addSecond());
        $this->actingAs($student->user)
            ->postJson($calendar, $payload)
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Alunos devem realizar agendamentos com pelo menos 24 horas de antecedência.');
        $this->assertDatabaseCount('appointments', 0);

        $this->travelTo($deadline);
        $this->postJson($calendar, $payload)->assertOk();
        $this->assertDatabaseCount('appointments', 1);
    }

    public static function bookingCalendars(): array
    {
        return [
            'agenda do aluno' => ['student-calendar.store'],
            'agenda do paciente' => ['patient-calendar.store'],
        ];
    }

    public function test_admin_cannot_book_patient_of_another_university(): void
    {
        $student = $this->makeStudent();
        $enrollment = $this->makeEnrollment($student);
        $foreignPatient = $this->makePatient(null, University::factory()->create());

        $this->actingAs($this->makeUser(Role::ADMIN))
            ->postJson(route('student-calendar.store', $student->id), $this->bookingPayload($enrollment, $foreignPatient))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('patient_id');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_admin_cannot_book_on_enrollment_of_another_university(): void
    {
        $patient = $this->makePatient(null);
        $foreignEnrollment = $this->makeEnrollment($this->makeStudent(), University::factory()->create());

        $this->actingAs($this->makeUser(Role::ADMIN))
            ->postJson(route('patient-calendar.store', $patient->id), $this->bookingPayload($foreignEnrollment, $patient))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('schedule_enrollment_id');

        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_admin_cannot_move_appointment_to_patient_of_another_university(): void
    {
        $student = $this->makeStudent();
        $enrollment = $this->makeEnrollment($student);
        $patient = $this->makePatient($student);
        $foreignPatient = $this->makePatient(null, University::factory()->create());
        $payload = $this->bookingPayload($enrollment, $patient);

        $appointment = Appointment::query()->create([
            ...$payload,
            'student_id' => $student->id,
        ]);

        $this->actingAs($this->makeUser(Role::ADMIN))
            ->putJson(route('student-calendar.updateAppointment', $appointment->id), [
                ...$payload,
                'patient_id' => $foreignPatient->id,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('patient_id');

        $this->assertSame($patient->id, $appointment->fresh()->patient_id);
    }

    public function test_admin_cannot_book_on_calendar_of_student_from_another_university(): void
    {
        $patient = $this->makePatient(null);
        $enrollment = $this->makeEnrollment($this->makeStudent());

        $foreignUniversity = University::factory()->create();
        $foreignStudent = Student::query()->withoutGlobalScopes()->create([
            'university_id' => $foreignUniversity->id,
            'user_id' => User::factory()->create(['university_id' => $foreignUniversity->id])->id,
            'person_id' => Person::query()->create(['university_id' => $foreignUniversity->id, 'name' => 'Externo'])->id,
            'registration' => 'RA-EXT',
        ]);

        $this->actingAs($this->makeUser(Role::ADMIN))
            ->postJson(route('student-calendar.store', $foreignStudent->id), $this->bookingPayload($enrollment, $patient))
            ->assertNotFound();
    }

    public function test_admin_can_update_patient_details_with_all_address_fields_blank(): void
    {
        $patient = $this->makePatient(null);

        $this->actingAs($this->makeUser(Role::ADMIN))
            ->patchJson(route('patients.update', $patient), [
                'name' => 'Nome atualizado',
                'biological_sex' => 'female',
                'cep' => null,
                'street' => null,
                'number' => null,
                'neighborhood' => null,
                'city' => null,
                'state' => null,
                'complement' => null,
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nome atualizado')
            ->assertJsonPath('data.address', null);

        $this->assertFalse($patient->address()->exists());
    }

    public function test_admin_can_save_and_update_a_partial_patient_address(): void
    {
        $patient = $this->makePatient(null);
        $this->actingAs($this->makeUser(Role::ADMIN));

        $this->patchJson(route('patients.update', $patient), [
            'biological_sex' => 'female',
            'street' => 'Rua das Flores',
            'number' => '0',
        ])
            ->assertOk()
            ->assertJsonPath('data.address.cep', null)
            ->assertJsonPath('data.address.street', 'Rua das Flores')
            ->assertJsonPath('data.address.number', '0');

        $this->patchJson(route('patients.update', $patient), [
            'name' => 'Nome atualizado',
            'biological_sex' => 'female',
            'number' => null,
        ])
            ->assertOk()
            ->assertJsonPath('data.address.street', 'Rua das Flores')
            ->assertJsonPath('data.address.number', null);
    }

    /**
     * @return array<string, mixed>
     */
    public function test_patient_deletion_preserves_clinical_records_even_when_archived(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $patient = $this->makePatient(null);
        $student = $this->makeStudent();
        $enrollment = $this->makeEnrollment($student);
        $appointment = $patient->appointments()->create([
            ...$this->bookingPayload($enrollment, $patient),
            'student_id' => $student->id,
        ]);
        $appointment->delete();

        $this->actingAs($admin)
            ->deleteJson(route('patients.destroy', $patient))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('patient')
            ->assertJsonPath('message', 'Não é possível excluir este paciente porque ele já possui vínculos. Para preservar o histórico, apenas deixe o cadastro inativo.');

        $this->assertNotSoftDeleted($patient);
        $this->assertSoftDeleted($appointment);

        $anotherPatient = $this->makePatient(null);
        $evaluation = $anotherPatient->evaluations()->create([
            'user_id' => $admin->id,
            'evaluated_at' => now(),
        ]);
        $evaluation->delete();

        $this->deleteJson(route('patients.destroy', $anotherPatient))->assertUnprocessable();
        $this->assertNotSoftDeleted($anotherPatient);
        $this->assertSoftDeleted($evaluation);
    }

    public function test_patient_deletion_blocks_active_student_and_clinic_links(): void
    {
        $studentPatient = $this->makePatient($this->makeStudent());
        $clinicPatient = $this->makePatient(null);
        $prePatient = PrePatient::create([
            'university_id' => $this->university->id,
            'name' => $clinicPatient->name,
            'biological_sex' => 'female',
            'patient_type' => 'adult',
        ]);
        $clinicPatient->prePatient()->associate($prePatient)->save();
        ClinicWaitingList::create([
            'pre_patient_id' => $prePatient->id,
            'clinic_id' => $this->makeSlot()->clinic_id,
            'enrolled_at' => now(),
        ]);

        $this->actingAs($this->makeUser(Role::ADMIN))
            ->deleteJson(route('patients.destroy', $studentPatient))
            ->assertUnprocessable();
        $this->deleteJson(route('patients.destroy', $clinicPatient))->assertUnprocessable();
        $this->assertNotSoftDeleted($studentPatient);
        $this->assertNotSoftDeleted($clinicPatient);
    }

    public function test_inactivation_requires_resolving_pending_appointments_and_prevents_new_bookings(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $enrollment = $this->makeEnrollment($student);
        $payload = $this->bookingPayload($enrollment, $patient);
        $appointment = $patient->appointments()->create([...$payload, 'student_id' => $student->id]);

        $this->actingAs($this->makeUser(Role::ADMIN))
            ->deleteJson(route('patients.deactivate', $patient))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $this->patchJson(route('patients.update.student-data', $patient), [
            'code' => $patient->code,
            'status' => Patient::STATUS_INATIVO,
        ])->assertUnprocessable()->assertJsonValidationErrors('status');

        $appointment->update(['status' => Appointment::STATUS_CANCELED]);
        $this->deleteJson(route('patients.deactivate', $patient))->assertOk();
        $this->assertSame(Patient::STATUS_INATIVO, $patient->fresh()->status);
        $this->assertNotSoftDeleted($appointment);

        $message = 'Não é possível agendar para um paciente inativo ou excluído.';
        $this->postJson(route('patient-calendar.store', $patient), $payload)
            ->assertUnprocessable()
            ->assertJsonPath('message', $message);
        $this->actingAs($student->user)
            ->postJson(route('student-calendar.store', $student), $payload)
            ->assertUnprocessable()
            ->assertJsonPath('message', $message);
        $this->actingAs($this->makeUser(Role::RECEPTIONIST))
            ->patchJson(route('dashboard.receptionist.appointments.status', $appointment), [
                'status' => Appointment::STATUS_SCHEDULED,
            ])->assertUnprocessable()->assertJsonPath('message', $message);
        $this->assertSame(Appointment::STATUS_CANCELED, $appointment->fresh()->status);
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_reconverting_an_archived_patient_reuses_the_original_record(): void
    {
        $prePatient = PrePatient::create([
            'university_id' => $this->university->id,
            'name' => 'Paciente convertido',
            'cpf' => '12345678900',
            'biological_sex' => 'female',
            'patient_type' => 'adult',
        ]);

        $this->actingAs($this->makeUser(Role::ADMIN));
        $payload = ['code' => 'A-TESTE'];
        $patientId = $this->postJson(route('pre-patients.convert', $prePatient), $payload)
            ->assertOk()
            ->json('data.id');

        $this->deleteJson(route('patients.destroy', $patientId))->assertOk();
        $this->assertSoftDeleted('patients', ['id' => $patientId]);
        $this->postJson(route('pre-patients.undo-conversion', $prePatient))->assertOk();
        $this->postJson(route('pre-patients.convert', $prePatient), $payload)
            ->assertOk()
            ->assertJsonPath('data.id', $patientId);

        $this->assertNotSoftDeleted('patients', ['id' => $patientId]);
        $this->assertDatabaseCount('patients', 1);
    }

    private function bookingPayload(ScheduleEnrollment $enrollment, Patient $patient): array
    {
        $date = $enrollment->slot->date->toDateString();

        return [
            'schedule_enrollment_id' => $enrollment->id,
            'patient_id' => $patient->id,
            'procedure_id' => null,
            'status' => 'scheduled',
            'scheduled_start_at' => "{$date} 09:00:00",
            'scheduled_end_at' => "{$date} 10:00:00",
        ];
    }

    private function makeUser(int $roleId): User
    {
        $user = User::factory()->create(['university_id' => $this->university->id]);
        $user->assignRole($roleId);

        return $user;
    }

    private function makeStudent(): Student
    {
        $user = $this->makeUser(Role::STUDENT);

        $person = Person::query()->create([
            'university_id' => $this->university->id,
            'user_id' => $user->id,
            'name' => 'Aluno '.$user->id,
        ]);

        return Student::query()->create([
            'university_id' => $this->university->id,
            'user_id' => $user->id,
            'person_id' => $person->id,
            'registration' => 'RA'.$user->id,
        ])->load('user');
    }

    private function makePatient(?Student $student, ?University $university = null): Patient
    {
        $patient = Patient::query()->create([
            'university_id' => ($university ?? $this->university)->id,
            'name' => 'Paciente '.fake()->unique()->numerify('####'),
            'patient_type' => 'adult',
            'code' => 'A-'.fake()->unique()->numerify('####'),
            'status' => Patient::STATUS_ATIVO,
        ]);

        $student?->patients()->attach($patient->id);

        return $patient;
    }

    private function makeSlot(?University $university = null): ScheduleSlot
    {
        $university ??= $this->university;

        $period = Period::query()->firstOrCreate([
            'university_id' => $university->id,
            'academic_year' => 5,
            'semester' => 1,
            'calendar_year' => (int) now()->year,
        ]);

        $clinic = Clinic::query()->create([
            'university_id' => $university->id,
            'name' => 'Clínica '.fake()->unique()->word(),
            'active' => true,
        ]);

        return ScheduleSlot::query()->create([
            'university_id' => $university->id,
            'period_id' => $period->id,
            'clinic_id' => $clinic->id,
            'date' => now()->addDays(3)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'available_slots' => 4,
        ]);
    }

    private function makeEnrollment(Student $student, ?University $university = null): ScheduleEnrollment
    {
        return ScheduleEnrollment::query()->create([
            'schedule_slot_id' => $this->makeSlot($university)->id,
            'student_id' => $student->id,
            'status' => ScheduleEnrollment::STATUS_ACTIVE,
        ])->load('slot');
    }
}
