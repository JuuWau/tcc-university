<?php

namespace Tests\Feature;

use App\Constants\StudentPeriodExitReasons;
use App\Models\Appointment;
use App\Models\ClinicalEvaluation;
use App\Models\Patient;
use App\Models\Period;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ScheduleSlot;
use App\Models\University;
use App\Models\User;
use Database\Seeders\DemoScenarioSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoScenarioSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_admin_access_depends_on_email_verification(): void
    {
        $this->seed(DemoScenarioSeeder::class);

        $admin = User::where('email', 'admin@demo.acadent.test')->firstOrFail();
        $this->assertNull($admin->invite);
        $this->assertTrue($admin->hasVerifiedEmail());

        $credentials = ['email' => $admin->email, 'password' => DemoScenarioSeeder::PASSWORD];

        $this->post(route('login.store'), $credentials)->assertRedirect(route('initialPage'));
        $this->get(route('initialPage'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('home'));

        $admin->markEmailAsUnverified();

        $this->post(route('login.store'), $credentials)->assertRedirect(route('initialPage'));
        $this->get(route('initialPage'))->assertRedirect(route('verification.notice'));
        $this->getJson(route('admin.data'))->assertForbidden();
    }

    public function test_demo_supports_reports_new_bookings_and_student_progression(): void
    {
        $this->travelTo(Carbon::parse('2026-12-03 07:00:00'));
        $this->seed(DemoScenarioSeeder::class);

        $admin = User::where('email', 'admin@demo.acadent.test')->firstOrFail();
        $receptionist = User::where('email', 'recepcao@demo.acadent.test')->firstOrFail();
        $professor = User::where('email', 'professor@demo.acadent.test')->firstOrFail();
        $studentUser = User::where('email', 'aluno01@demo.acadent.test')->firstOrFail();
        $student = $studentUser->student;
        $patient = Patient::where('code', 'A-0001')->firstOrFail();

        $this->assertTrue(Hash::check(DemoScenarioSeeder::PASSWORD, $studentUser->password));
        $this->assertCount(2, $patient->students);
        $this->assertSame(4, $student->currentPeriod->period->academic_year);
        $historicalPeriod = $student->periods()->where('calendar_year', 2025)->firstOrFail();
        $this->assertSame(3, $historicalPeriod->academic_year);
        $this->assertSame(StudentPeriodExitReasons::PROGRESSION, $historicalPeriod->pivot->exit_reason);

        $this->actingAs($admin)
            ->getJson('/reports/appointments/data?period_id='.$historicalPeriod->id)
            ->assertOk()
            ->assertJsonPath('summary.completed', 2);

        $this->getJson(route('reports.students.data', ['period_id' => $student->currentPeriod->period_id]))
            ->assertOk()->assertJsonPath('students.total', 6);
        $this->getJson(route('reports.clinics.data', ['period_id' => $historicalPeriod->id]))
            ->assertOk()->assertJsonPath('summary.with_schedule', 1);
        $this->getJson(route('reports.students.performance.data', ['period_id' => $historicalPeriod->id]))
            ->assertOk()->assertJsonPath('students.total', 4);
        $this->getJson(route('reports.patients.data', ['patient_type' => 'pediatrics']))
            ->assertOk()->assertJsonPath('summary.total', 2);

        $this->actingAs($receptionist)
            ->getJson('/appointments-confirmation/list?date='.today()->toDateString())
            ->assertOk()->assertJsonCount(4, 'data');
        $this->actingAs($professor)->getJson(route('dashboard.professor.data'))->assertOk();
        foreach (['professor02', 'professor03'] as $login) {
            $additionalProfessor = User::where('email', "{$login}@demo.acadent.test")->firstOrFail();
            $this->actingAs($additionalProfessor)->getJson(route('dashboard.professor.upcoming-sessions'))
                ->assertOk()->assertJsonCount(1, 'data');
        }

        $this->actingAs($studentUser)
            ->getJson(route('dashboard.student.data'))
            ->assertOk()
            ->assertJsonPath('data.summary.completed_appointments', 2)
            ->assertJsonPath('data.summary.upcoming_appointments', 2);

        $this->getJson(route('patients.evaluations.index', $patient))
            ->assertOk()
            ->assertJsonCount(1, 'evaluations')
            ->assertJsonPath('evaluations.0.status', ClinicalEvaluation::STATUS_DRAFT)
            ->assertJsonPath('evaluations.0.can_manage', true)
            ->assertJsonPath('evaluations.0.items.0.procedure.name', 'Avaliação odontológica');

        $slot = ScheduleSlot::where('period_id', $student->currentPeriod->period_id)
            ->whereDate('date', today()->addDays(3))
            ->firstOrFail();

        $this->postJson(route('schedules.enrollment.enrollSlot'), ['slot_id' => $slot->id])->assertOk();
        $enrollment = $slot->enrollments()->where('student_id', $student->id)->firstOrFail();
        $response = $this->postJson(route('student-calendar.store', $student), [
            'schedule_enrollment_id' => $enrollment->id,
            'patient_id' => $patient->id,
            'procedure_id' => $slot->clinic->specialties()->firstOrFail()->procedures()->firstOrFail()->id,
            'scheduled_start_at' => $slot->date->copy()->setTime(8, 0)->toDateTimeString(),
            'scheduled_end_at' => $slot->date->copy()->setTime(9, 0)->toDateTimeString(),
            'status' => Appointment::STATUS_SCHEDULED,
        ])->assertOk();

        $nextPeriod = Period::query()->where('calendar_year', 2027)
            ->where('academic_year', 5)->firstOrFail();

        $this->actingAs($admin)
            ->patchJson(route('students.update.academic-data', $student), [
                'registration' => $student->registration,
                'period' => $nextPeriod->id,
                'period_change_reason' => StudentPeriodExitReasons::PROGRESSION,
            ])->assertOk();

        $this->assertDatabaseHas('appointments', [
            'id' => $response->json('data.id'),
            'status' => Appointment::STATUS_CANCELED,
        ]);
        $this->assertSame(2, Appointment::where('student_id', $student->id)->where('status', Appointment::STATUS_COMPLETED)->count());
    }

    public function test_demo_profiles_have_the_data_needed_for_the_edit_forms(): void
    {
        $this->seed(DemoScenarioSeeder::class);

        $admin = User::where('email', 'admin@demo.acadent.test')->firstOrFail();
        $this->actingAs($admin);

        $profiles = $admin->university->users()->whereNotNull('email_verified_at')
            ->with(['person.address', 'student'])->get();

        foreach ($profiles as $user) {
            $person = $user->person;
            $route = $user->student ? route('students.update', $user->student) : route('users.update', $user);

            $this->patchJson($route, [
                'email' => $user->email,
                ...$person->only(['name', 'cpf', 'birth_date', 'phone']),
                ...($person->address?->only(['cep', 'street', 'number', 'neighborhood', 'city', 'state']) ?? []),
            ])->assertOk();
        }

        $invitePending = User::where('email', 'aluno13@demo.acadent.test')->firstOrFail();
        $this->assertNull($invitePending->person->cpf);

        foreach (['A-0001' => 'adult', 'P-0017' => 'pediatrics', 'A-0019' => 'adult'] as $code => $type) {
            $patient = $admin->university->patients()->where('code', $code)->firstOrFail();
            $this->assertSame($type, $patient->patient_type);
            $this->assertNotEmpty($patient->cpf);
            $this->assertNotEmpty($patient->phone);

            $this->patchJson(route('patients.update', $patient), $patient->only([
                'name', 'email', 'cpf', 'phone', 'birth_date', 'biological_sex', 'patient_type',
            ]))->assertOk();
        }
    }

    public function test_demo_is_repeatable_and_preserves_existing_data_and_role_permissions(): void
    {
        $this->travelTo(Carbon::parse('2027-01-02 10:00:00'));
        $this->seed(RoleSeeder::class);
        $role = Role::findOrFail(Role::ADMIN);
        $role->givePermissionTo(Permission::findOrCreate('existing.custom.permission'));
        $existingUser = User::factory()->create();
        $existingUser->assignRole($role);

        $this->seed(DemoScenarioSeeder::class);
        $university = University::where('slug', DemoScenarioSeeder::UNIVERSITY_SLUG)->firstOrFail();
        $manualUser = User::factory()->create(['university_id' => $university->id, 'email' => 'manual@demo.acadent.test']);
        $manualPerson = $manualUser->person()->create([
            'university_id' => $university->id,
            'name' => 'Perfil criado manualmente',
        ]);
        $professor = $university->users()->where('email', 'professor02@demo.acadent.test')->firstOrFail()->person;
        $originalCpf = $professor->cpf;
        $professor->update(['cpf' => null, 'phone' => '(11) 00000-2222']);
        $professor->address()->update(['number' => '51', 'neighborhood' => null]);
        $existingUser->person()->create([
            'university_id' => $existingUser->university_id,
            'name' => 'Pessoa fora da demonstração',
            'cpf' => $originalCpf,
        ]);
        $patient = $university->patients()->where('code', 'A-0001')->firstOrFail();
        $patient->update(['name' => 'Nome atualizado no teste manual']);
        $evaluation = $patient->evaluations()->firstOrFail();
        $evaluation->update(['notes' => 'Anotações editadas no teste manual.']);
        $additionalPatient = $university->patients()->where('code', 'A-0019')->firstOrFail();
        $additionalPatient->update(['code' => 'A-0050', 'phone' => null]);
        $pediatricPatient = $university->patients()->where('code', 'P-0017')->firstOrFail();
        $pediatricPatient->update(['patient_type' => 'pediatric']);
        $this->assertSame(1, $additionalPatient->evaluations()->forceDelete());

        $this->seed(DemoScenarioSeeder::class);

        $this->assertSame(2, University::count());
        $this->assertSame(16, $university->students()->withTrashed()->count());
        $this->assertSame(12, $university->users()->role(Role::STUDENT)->whereNotNull('email_verified_at')->count());
        $this->assertSame(20, $university->patients()->count());
        $this->assertTrue($university->patients()->whereDoesntHave('students')->doesntExist());
        $this->assertSame(3, $university->users()->role(Role::PROFESSOR)->count());
        $this->assertSame(3, $university->users()->role(Role::RECEPTIONIST)->count());
        $this->assertSame(30, Appointment::count());
        $this->assertTrue($university->patients()->whereDoesntHave('evaluations')->doesntExist());
        $this->assertSame(10, ClinicalEvaluation::where('status', ClinicalEvaluation::STATUS_DRAFT)->count());
        $this->assertSame(10, ClinicalEvaluation::where('status', ClinicalEvaluation::STATUS_COMPLETED)->count());
        $this->assertSame('Anotações editadas no teste manual.', $evaluation->fresh()->notes);
        $this->assertSame($additionalPatient->students()->firstOrFail()->user_id, $additionalPatient->evaluations()->sole()->user_id);
        $this->assertSame('Nome atualizado no teste manual', $patient->fresh()->name);
        $this->assertSame('A-0050', $additionalPatient->fresh()->code);
        $this->assertNotEmpty($additionalPatient->fresh()->phone);
        $this->assertSame('pediatrics', $pediatricPatient->fresh()->patient_type);
        $professor->refresh();
        $this->assertNotEmpty($professor->cpf);
        $this->assertNotSame($originalCpf, $professor->cpf);
        $this->assertSame('(11) 00000-2222', $professor->phone);
        $this->assertSame('51', $professor->address->number);
        $this->assertNotEmpty($professor->address->neighborhood);
        $this->assertNull($existingUser->person->phone);
        $this->assertNull($manualPerson->fresh()->cpf);
        $this->assertSame(['existing.custom.permission'], $existingUser->fresh()->getAllPermissions()->pluck('name')->all());
    }
}
