<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Clinic;
use App\Models\Period;
use App\Models\Permission;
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

class OpenClinicSchedulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_open_clinic_schedules_are_sorted_before_pagination(): void
    {
        $university = University::factory()->create();
        $user = User::factory()->for($university)->create();
        $user->givePermissionTo(Permission::findOrCreate('open-schedule-management.view', 'web'));

        $clinic = Clinic::query()->create(['university_id' => $university->id, 'name' => 'Clínica Escola']);
        $period = Period::query()->create([
            'university_id' => $university->id,
            'academic_year' => 3,
            'semester' => 1,
            'calendar_year' => now()->year,
        ]);

        $slotIds = [];
        foreach ([4, 5, 1, 2, 3, 5] as $position) {
            $slot = ScheduleSlot::query()->create([
                'university_id' => $university->id,
                'clinic_id' => $clinic->id,
                'period_id' => $period->id,
                'date' => now()->addDays($position)->toDateString(),
                'start_time' => sprintf('%02d:00', $position + 8),
                'end_time' => '17:00',
                'available_slots' => $position,
            ]);
            $responsible = User::factory()->for($university)->create();
            $responsible->person()->save(new Person([
                'university_id' => $university->id,
                'name' => ['Ana', 'Bruna', 'Carlos', 'Daniela', 'Eduardo'][$position - 1],
            ]));
            $slot->responsibles()->attach($responsible);
            $slotIds[] = $slot->id;
        }

        $this->actingAs($user);
        $headers = [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()) ?? '',
        ];

        foreach (['date', 'start_time', 'responsible_names', 'available_slots'] as $field) {
            foreach (['asc' => [2, 3, 4, 0, 1, 5], 'desc' => [1, 5, 0, 4, 3, 2]] as $direction => $order) {
                $query = [
                    'clinic' => $clinic,
                    'period_id' => $period->id,
                    'per_page' => 5,
                    'sort_field' => $field,
                    'sort_dir' => $direction,
                ];
                $expectedIds = array_map(fn (int $index) => $slotIds[$index], $order);

                foreach (array_chunk($expectedIds, 5) as $index => $expectedPage) {
                    $response = $this->get(route('schedules.openClinics.show', $query + ['page' => $index + 1]), $headers);

                    $response->assertOk()
                        ->assertJsonPath('props.filters.sort_field', $field)
                        ->assertJsonPath('props.filters.sort_dir', $direction)
                        ->assertJsonPath('props.slots.total', 6);
                    $this->assertSame($expectedPage, array_column($response->json('props.slots.data'), 'id'));
                }
            }
        }
    }

    public function test_admin_can_find_edit_and_add_a_student_to_a_closed_schedule(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00'));
        $university = University::factory()->create();
        $admin = User::factory()->for($university)->create();
        $admin->assignRole(Role::forceCreate(['id' => Role::ADMIN, 'name' => 'Admin', 'slug' => 'admin', 'guard_name' => 'web']));
        foreach (['open-schedule-management.view', 'open-schedule-management.updateSlot', 'open-schedule-management.enrollStudent'] as $permission) {
            $admin->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        $clinic = Clinic::create(['university_id' => $university->id, 'name' => 'Clínica Escola']);
        $pastOnlyClinic = Clinic::create(['university_id' => $university->id, 'name' => 'Clínica com histórico']);
        $closedPeriod = Period::create([
            'university_id' => $university->id, 'academic_year' => 3, 'semester' => 1, 'calendar_year' => 2026,
        ]);
        $openPeriod = Period::create([
            'university_id' => $university->id, 'academic_year' => 3, 'semester' => 2, 'calendar_year' => 2026,
        ]);
        $slotData = [
            'university_id' => $university->id, 'clinic_id' => $clinic->id,
            'start_time' => '08:00', 'end_time' => '12:00', 'available_slots' => 4,
        ];
        $closed = ScheduleSlot::create($slotData + ['period_id' => $closedPeriod->id, 'date' => '2026-12-06']);
        $today = ScheduleSlot::create($slotData + ['period_id' => $openPeriod->id, 'date' => '2026-12-07']);
        $older = ScheduleSlot::create($slotData + ['period_id' => $closedPeriod->id, 'date' => '2026-12-05']);
        ScheduleSlot::create([...$slotData, 'clinic_id' => $pastOnlyClinic->id, 'period_id' => $closedPeriod->id, 'date' => '2026-12-06']);

        $studentUser = User::factory()->for($university)->create();
        $studentUser->givePermissionTo(Permission::findOrCreate('open-schedule-management-student.view', 'web'));
        $person = $studentUser->person()->create(['university_id' => $university->id, 'name' => 'Estudante']);
        $student = $studentUser->student()->create([
            'university_id' => $university->id, 'person_id' => $person->id, 'registration' => '20260001',
        ]);
        $student->currentPeriod()->create(['period_id' => $closedPeriod->id, 'started_at' => today(), 'is_current' => true]);

        $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()) ?? ''];
        $this->actingAs($admin)->get(route('schedules.openClinics.show', $clinic), $headers)
            ->assertOk()->assertJsonPath('props.canViewClosedSchedules', true)
            ->assertJsonPath('props.filters.schedule_status', 'open')
            ->assertJsonPath('props.slots.total', 1)
            ->assertJsonPath('props.slots.data.0.id', $today->id);

        $this->get(route('schedules.openClinics.show', ['clinic' => $clinic, 'schedule_status' => 'closed']), $headers)
            ->assertOk()->assertJsonPath('props.filters.schedule_status', 'closed')
            ->assertJsonPath('props.periods', [['id' => $closedPeriod->id, 'label' => $closedPeriod->label]])
            ->assertJsonPath('props.slots.total', 2)
            ->assertJsonPath('props.slots.data.0.id', $closed->id)
            ->assertJsonPath('props.slots.data.1.id', $older->id);
        $this->get(route('schedules.openClinics.show', [
            'clinic' => $clinic, 'schedule_status' => 'closed', 'date' => '2026-12-05',
        ]), $headers)->assertOk()
            ->assertJsonPath('props.slots.total', 1)
            ->assertJsonPath('props.slots.data.0.id', $older->id);

        $this->getJson(route('schedules.openClinics.table'))->assertOk()
            ->assertJsonFragment(['clinic_id' => $pastOnlyClinic->id, 'open_slots_count' => 0]);
        $this->getJson(route('students.options', ['period_id' => $closedPeriod->id, 'date' => '2026-12-06']))
            ->assertOk()->assertJsonPath('0.value', $student->id);
        $this->postJson(route('schedules.enrollment.store'), [
            'schedule_slot_ids' => [$closed->id], 'student_ids' => [$student->id],
        ])->assertOk();
        $this->assertDatabaseHas('schedule_enrollments', [
            'schedule_slot_id' => $closed->id, 'student_id' => $student->id, 'status' => ScheduleEnrollment::STATUS_ACTIVE,
        ]);

        $this->patchJson(route('schedules.slots.update', $closed), [
            'date' => '2026-12-06', 'start_time' => '08:00', 'end_time' => '13:00', 'available_slots' => 4,
        ])->assertOk();
        $this->assertSame('13:00', substr($closed->fresh()->end_time, 0, 5));

        $staff = User::factory()->for($university)->create();
        $staff->givePermissionTo('open-schedule-management.view');
        $this->actingAs($staff)->get(route('schedules.openClinics.show', ['clinic' => $clinic, 'schedule_status' => 'closed']), $headers)
            ->assertForbidden();
        $this->getJson(route('schedules.openClinics.table'))->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($studentUser)->getJson(route('schedules.enrollment.openClinic.table', ['clinic' => $clinic, 'schedule_status' => 'closed']))
            ->assertOk()->assertJsonPath('slots.total', 0);
    }

    public function test_student_can_sort_open_schedules_in_their_current_period_across_pages(): void
    {
        $university = University::factory()->create();
        $user = User::factory()->for($university)->create();
        $user->givePermissionTo(Permission::findOrCreate('open-schedule-management-student.view', 'web'));
        $person = $user->person()->create(['university_id' => $university->id, 'name' => 'Aluno']);
        $student = $user->student()->create([
            'university_id' => $university->id,
            'person_id' => $person->id,
            'registration' => '20260001',
        ]);

        $clinic = Clinic::query()->create(['university_id' => $university->id, 'name' => 'Clínica Escola']);
        $periods = [];
        foreach ([3, 4] as $year) {
            $periods[$year] = Period::query()->create([
                'university_id' => $university->id,
                'academic_year' => $year,
                'semester' => 1,
                'calendar_year' => now()->year,
            ]);
        }

        $student->currentPeriod()->create([
            'period_id' => $periods[4]->id,
            'started_at' => today(),
            'is_current' => true,
        ]);

        $date = now()->addDay()->toDateString();
        $slots = [];
        foreach ([4, 4, 3, 4, 4, 4, 4] as $index => $year) {
            $slots[] = ScheduleSlot::query()->create([
                'university_id' => $university->id,
                'clinic_id' => $clinic->id,
                'period_id' => $periods[$year]->id,
                'date' => $date,
                'start_time' => sprintf('%02d:00', $index + 8),
                'end_time' => '17:00',
                'available_slots' => 2,
                'allow_student_booking' => true,
            ]);
        }

        $slots[1]->enrollments()->create(['student_id' => $student->id]);
        $slots[3]->enrollments()->create([
            'student_id' => $student->id,
            'status' => ScheduleEnrollment::STATUS_CANCELED,
        ]);

        $this->actingAs($user);

        $expectedOrder = [
            'start_time' => ['asc' => [0, 1, 3, 4, 5, 6], 'desc' => [6, 5, 4, 3, 1, 0]],
            'is_enrolled' => ['asc' => [0, 3, 4, 5, 6, 1], 'desc' => [1, 0, 3, 4, 5, 6]],
        ];

        foreach ($expectedOrder as $field => $directions) {
            foreach ($directions as $direction => $order) {
                foreach (array_chunk($order, 5) as $index => $expectedPage) {
                    $response = $this->getJson(route('schedules.enrollment.openClinic.table', [
                        'clinic' => $clinic,
                        'date' => $date,
                        'period_id' => $periods[3]->id,
                        'per_page' => 5,
                        'page' => $index + 1,
                        'sort_field' => $field,
                        'sort_dir' => $direction,
                    ]))->assertOk()->assertJsonPath('slots.total', 6);

                    $expectedIds = array_map(fn (int $position) => $slots[$position]->id, $expectedPage);
                    $this->assertSame($expectedIds, array_column($response->json('slots.data'), 'id'));
                }
            }
        }
    }
}
