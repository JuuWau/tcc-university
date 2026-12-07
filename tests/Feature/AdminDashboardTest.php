<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Period;
use App\Models\Person;
use App\Models\Role;
use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const TABLE_ROUTES = [
        'dashboard.admin.appointments',
        'dashboard.admin.students',
        'dashboard.admin.patients',
    ];

    public function test_dashboard_supports_the_entire_history_and_custom_periods_over_a_year(): void
    {
        $university = University::factory()->create();
        $oldest = $this->recordActivity($university, '2020-03-01 08:00:00');
        $this->recordActivity($university, '2021-03-14 23:59:59');
        $start = $this->recordActivity($university, '2021-03-15 00:00:00');
        $end = $this->recordActivity($university, '2022-08-31 23:59:59');
        $this->recordActivity($university, '2022-09-01 00:00:00');
        $this->recordActivity($university, '2030-05-01 08:00:00');
        $this->recordActivity(University::factory()->create(), '2022-01-15 08:00:00');
        $this->signInAsAdmin($university);

        $all = ['period' => 'all'];
        $custom = ['period' => 'custom', 'start_date' => '2021-03-15', 'end_date' => '2022-08-31'];

        $this->getJson(route('admin.data', $all))
            ->assertOk()
            ->assertJsonPath('data.comparison', null)
            ->assertJsonPath('data.summary.appointments', 6)
            ->assertJsonPath('data.summary.new_students', 6)
            ->assertJsonPath('data.summary.new_patients', 6)
            ->assertJsonPath('data.summary.employees', 1)
            ->assertJsonPath('data.appointments_by_clinic.0.total', 6)
            ->assertJsonFragment(['status' => Appointment::STATUS_COMPLETED, 'total' => 6])
            ->assertJsonCount(11, 'data.appointments_evolution')
            ->assertJsonPath('data.appointments_evolution.0', ['label' => '2020', 'total' => 1])
            ->assertJsonPath('data.appointments_evolution.3', ['label' => '2023', 'total' => 0])
            ->assertJsonPath('data.appointments_evolution.10', ['label' => '2030', 'total' => 1]);

        $this->getJson(route('admin.data', $custom))
            ->assertOk()
            ->assertJsonPath('data.summary.appointments', 2)
            ->assertJsonPath('data.summary.new_students', 2)
            ->assertJsonPath('data.summary.new_patients', 2)
            ->assertJsonPath('data.comparison.appointments', 2)
            ->assertJsonPath('data.appointments_by_clinic.0.total', 2)
            ->assertJsonCount(18, 'data.appointments_evolution')
            ->assertJsonPath('data.appointments_evolution.0', ['label' => '03/2021', 'total' => 1])
            ->assertJsonPath('data.appointments_evolution.17', ['label' => '08/2022', 'total' => 1]);

        $this->getJson(route('admin.data', [
            'period' => 'custom',
            'start_date' => '2020-03-01',
            'end_date' => '2030-05-01',
        ]))->assertOk()
            ->assertJsonPath('data.summary.appointments', 6)
            ->assertJsonCount(11, 'data.appointments_evolution');

        foreach (self::TABLE_ROUTES as $index => $route) {
            $this->getJson(route($route, $all + ['per_page' => 5]))
                ->assertOk()
                ->assertJsonCount(5, 'data')
                ->assertJsonPath('meta.total', 6);
            $this->getJson(route($route, $all + ['per_page' => 5, 'page' => 2]))
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $oldest[$index]);
            $this->getJson(route($route, $custom))
                ->assertOk()
                ->assertJsonPath('meta.total', 2)
                ->assertJsonPath('data.0.id', $end[$index])
                ->assertJsonPath('data.1.id', $start[$index]);
        }
    }

    public function test_appointments_status_chart_counts_all_statuses_in_the_selected_period(): void
    {
        $university = University::factory()->create();
        [$completedId] = $this->recordActivity($university, '2026-05-01 08:00:00');

        foreach (array_diff(Appointment::statuses(), [Appointment::STATUS_COMPLETED]) as $index => $status) {
            $timestamp = Carbon::parse('2026-05-11 08:00:00')->addDays($index)->toDateTimeString();
            $this->recordActivity($university, $timestamp, $status);
        }

        $this->recordActivity($university, '2026-06-01 08:00:00', Appointment::STATUS_CANCELED);
        $this->recordActivity(University::factory()->create(), '2026-05-11 08:00:00', Appointment::STATUS_CONFIRMED);

        $this->signInAsAdmin($university);
        $period = ['period' => 'custom', 'start_date' => '2026-05-01', 'end_date' => '2026-05-31'];

        $this->getJson(route('dashboard.admin.appointments', $period + ['per_page' => 5]))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $completedId)
            ->assertJsonPath('data.0.status', Appointment::STATUS_COMPLETED);

        $this->getJson(route('admin.data', $period))
            ->assertOk()
            ->assertJsonPath('data.summary.appointments', 1)
            ->assertJsonPath('data.appointments_by_status', array_map(
                fn (string $status) => ['status' => $status, 'total' => 1],
                Appointment::statuses(),
            ));
    }

    public function test_empty_history_and_invalid_custom_periods(): void
    {
        $this->signInAsAdmin(University::factory()->create());

        $this->getJson(route('admin.data', ['period' => 'all']))
            ->assertOk()
            ->assertJsonPath('data.appointments_evolution', []);

        foreach (['admin.data', ...self::TABLE_ROUTES] as $route) {
            $this->getJson(route($route, ['period' => 'custom']))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['start_date', 'end_date']);
            $this->getJson(route($route, [
                'period' => 'custom',
                'start_date' => '2022-03-15',
                'end_date' => '2021-03-15',
            ]))->assertUnprocessable()->assertJsonValidationErrors('end_date');
        }
    }

    private function signInAsAdmin(University $university): void
    {
        $role = Role::forceCreate(['id' => Role::ADMIN, 'name' => 'Admin', 'slug' => 'admin', 'guard_name' => 'web']);
        $admin = User::factory()->create(['university_id' => $university->id]);
        $admin->assignRole($role);
        $this->actingAs($admin);
    }

    private function recordActivity(
        University $university,
        string $timestamp,
        string $status = Appointment::STATUS_COMPLETED,
    ): array {
        return $this->travelTo(Carbon::parse($timestamp), function (Carbon $date) use ($university, $status) {
            $user = User::factory()->create(['university_id' => $university->id]);
            $person = Person::create(['university_id' => $university->id, 'user_id' => $user->id, 'name' => 'Estudante']);
            $student = Student::create([
                'university_id' => $university->id,
                'user_id' => $user->id,
                'person_id' => $person->id,
                'registration' => (string) $user->id,
            ]);
            $patient = Patient::create([
                'university_id' => $university->id,
                'name' => 'Paciente',
                'code' => 'P'.$user->id,
                'patient_type' => 'adult',
                'status' => Patient::STATUS_ATIVO,
            ]);
            $clinic = Clinic::firstOrCreate(['university_id' => $university->id, 'name' => 'Clínica']);
            $period = Period::firstOrCreate([
                'university_id' => $university->id,
                'academic_year' => 4,
                'semester' => 1,
                'calendar_year' => $date->year,
            ]);
            $slot = ScheduleSlot::create([
                'university_id' => $university->id,
                'period_id' => $period->id,
                'clinic_id' => $clinic->id,
                'date' => $date->toDateString(),
                'start_time' => '08:00:00',
                'end_time' => '12:00:00',
                'available_slots' => 4,
            ]);
            $enrollment = ScheduleEnrollment::create([
                'schedule_slot_id' => $slot->id,
                'student_id' => $student->id,
                'status' => ScheduleEnrollment::STATUS_ACTIVE,
            ]);
            $appointment = Appointment::create([
                'schedule_enrollment_id' => $enrollment->id,
                'patient_id' => $patient->id,
                'student_id' => $student->id,
                'scheduled_start_at' => $date,
                'scheduled_end_at' => $date->copy()->addMinutes(30),
                'status' => $status,
            ]);

            return [$appointment->id, $student->id, $patient->code];
        });
    }
}
