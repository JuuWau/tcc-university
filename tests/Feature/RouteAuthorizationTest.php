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
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    /**
     * @return array<string, mixed>
     */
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
