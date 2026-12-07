<?php

namespace Tests\Feature;

use App\Constants\ActivityActions;
use App\Models\ActivityLog;
use App\Models\AttendanceReopening;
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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceAuthorizationTest extends TestCase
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

        Permission::findOrCreate('attendance.view', 'web');
        Permission::findOrCreate('attendance.update', 'web');

        foreach ([Role::ADMIN, Role::PROFESSOR] as $roleId) {
            Role::findById($roleId)->givePermissionTo(['attendance.view', 'attendance.update']);
        }

        $this->university = University::factory()->create();
    }

    public function test_responsible_professor_can_list_slot_students(): void
    {
        $professor = $this->makeUser(Role::PROFESSOR);
        $slot = $this->makeSlot($this->university);
        $slot->responsibles()->attach($professor->id);

        $this->actingAs($professor)
            ->getJson(route('attendance.students', $slot))
            ->assertOk()
            ->assertJsonPath('students', []);
    }

    public function test_professor_cannot_list_students_of_another_professor_slot(): void
    {
        $professor = $this->makeUser(Role::PROFESSOR);
        $slot = $this->makeSlot($this->university);
        $slot->responsibles()->attach($this->makeUser(Role::PROFESSOR)->id);

        $this->actingAs($professor)
            ->getJson(route('attendance.students', $slot))
            ->assertForbidden();
    }

    public function test_admin_can_list_any_slot_students_of_own_university(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $slot = $this->makeSlot($this->university);

        $this->actingAs($admin)
            ->getJson(route('attendance.students', $slot))
            ->assertOk();
    }

    public function test_admin_cannot_list_slot_students_of_another_university(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $slot = $this->makeSlot(University::factory()->create());

        $this->actingAs($admin)
            ->getJson(route('attendance.students', $slot))
            ->assertNotFound();
    }

    public function test_receptionist_cannot_view_or_update_attendance(): void
    {
        $receptionist = $this->makeUser(Role::RECEPTIONIST);
        $receptionist->givePermissionTo('attendance.update');
        $slot = $this->makeSlot($this->university);

        $this->actingAs($receptionist)
            ->getJson(route('attendance.students', $slot))
            ->assertForbidden();

        $this->actingAs($receptionist)
            ->putJson(route('attendance.updateAttendance', $slot), ['students' => []])
            ->assertForbidden();
    }

    public function test_student_cannot_list_slot_students(): void
    {
        $student = $this->makeUser(Role::STUDENT);
        $slot = $this->makeSlot($this->university);

        $this->actingAs($student)
            ->getJson(route('attendance.students', $slot))
            ->assertForbidden();
    }

    public function test_admin_sees_every_clinic_with_sessions_in_attendance_list(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $admin->givePermissionTo('attendance.view');
        $slot = $this->makeSlot($this->university);

        $this->actingAs($admin)
            ->getJson(route('attendance.clinics.table'))
            ->assertOk()
            ->assertJsonPath('data.0.clinic_id', $slot->clinic_id);
    }

    public function test_user_without_attendance_permission_cannot_list_attendance_clinics(): void
    {
        $student = $this->makeUser(Role::STUDENT);

        $this->actingAs($student)
            ->getJson(route('attendance.clinics.table'))
            ->assertForbidden();
    }

    public function test_dates_of_another_university_clinic_are_not_found(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $slot = $this->makeSlot(University::factory()->create());

        $this->actingAs($admin)
            ->getJson(route('attendance.dates', [
                'clinic' => $slot->clinic_id,
                'period_id' => $slot->period_id,
            ]))
            ->assertNotFound();
    }

    public function test_only_admins_can_view_future_attendance_sessions(): void
    {
        $this->travelTo(Carbon::parse('2026-12-07 10:00:00'));
        $professor = $this->makeUser(Role::PROFESSOR);
        $colleague = $this->makeUser(Role::PROFESSOR);
        $admin = $this->makeUser(Role::ADMIN);
        $admin->assignRole(Role::PROFESSOR);

        $today = $this->makeSlot($this->university);
        $yesterday = $today->replicate()->fill(['date' => '2026-12-06']);
        $yesterday->save();
        $tomorrow = $today->replicate()->fill(['date' => '2026-12-08']);
        $tomorrow->save();
        $otherSession = $today->replicate()->fill(['start_time' => '13:00', 'end_time' => '16:00']);
        $otherSession->save();

        $yesterday->responsibles()->attach($professor);
        $today->responsibles()->attach($professor);
        $tomorrow->responsibles()->attach($professor);
        $otherSession->responsibles()->attach($colleague);

        $dates = route('attendance.dates', ['clinic' => $today->clinic_id, 'period_id' => $today->period_id]);

        $this->actingAs($professor)->getJson($dates)
            ->assertOk()
            ->assertJsonCount(2, 'dates')
            ->assertJsonPath('dates.0.id', $yesterday->id)
            ->assertJsonPath('dates.1.id', $today->id);

        $this->getJson(route('attendance.students', $tomorrow))->assertForbidden();
        $this->putJson(route('attendance.updateAttendance', $tomorrow), [])->assertForbidden();

        $this->actingAs($admin)->getJson($dates)
            ->assertOk()->assertJsonCount(4, 'dates')
            ->assertJsonPath('dates.2.id', $otherSession->id)
            ->assertJsonPath('dates.3.id', $tomorrow->id)
            ->assertJsonPath('dates.3.label', '08/12/2026 · 08:00 às 12:00');
        $this->getJson(route('attendance.students', $tomorrow))->assertOk();

        $this->travelTo(Carbon::parse('2026-12-08 00:00:00'));
        $this->actingAs($professor)->getJson($dates)
            ->assertOk()->assertJsonCount(3, 'dates')
            ->assertJsonPath('dates.2.id', $tomorrow->id)
            ->assertJsonPath('dates.2.editable', true);
    }

    public function test_attendance_only_accepts_enrollments_of_the_slot(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $slot = $this->makeSlot($this->university);
        $otherSlotEnrollment = $this->makeEnrollment($this->makeSlot($this->university));

        $this->actingAs($admin)
            ->putJson(route('attendance.updateAttendance', $slot), [
                'revision' => $this->attendanceRevision($slot),
                'students' => [['id' => $otherSlotEnrollment->id, 'attended' => true]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('students.0.id');
    }

    public function test_saving_attendance_marks_blank_fields_as_missed(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $slot = $this->makeSlot($this->university);
        $blank = $this->makeEnrollment($slot);
        $omitted = $this->makeEnrollment($slot);
        $absent = $this->makeEnrollment($slot);
        $present = $this->makeEnrollment($slot);
        $unsubmitted = $this->makeEnrollment($slot);

        $this->actingAs($admin)
            ->putJson(route('attendance.updateAttendance', $slot), [
                'revision' => $this->attendanceRevision($slot),
                'students' => [
                    ['id' => $blank->id, 'attended' => null],
                    ['id' => $omitted->id],
                    ['id' => $absent->id, 'attended' => false],
                    ['id' => $present->id, 'attended' => true],
                ],
            ])->assertOk();

        $this->assertSame(ScheduleEnrollment::STATUS_MISSED, $blank->fresh()->status);
        $this->assertSame(ScheduleEnrollment::STATUS_MISSED, $omitted->fresh()->status);
        $this->assertSame(ScheduleEnrollment::STATUS_MISSED, $absent->fresh()->status);
        $this->assertSame(ScheduleEnrollment::STATUS_ATTENDED, $present->fresh()->status);
        $this->assertSame(ScheduleEnrollment::STATUS_ACTIVE, $unsubmitted->fresh()->status);
    }

    public function test_attendance_does_not_change_canceled_enrollments(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $slot = $this->makeSlot($this->university);
        $enrollment = $this->makeEnrollment($slot);
        $enrollment->update(['status' => ScheduleEnrollment::STATUS_CANCELED]);

        $this->actingAs($admin)
            ->putJson(route('attendance.updateAttendance', $slot), [
                'revision' => $this->attendanceRevision($slot),
                'students' => [['id' => $enrollment->id]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('students.0.id');

        $this->assertSame(ScheduleEnrollment::STATUS_CANCELED, $enrollment->fresh()->status);
    }

    public function test_reopening_applies_only_to_the_approved_professor_and_session_for_twenty_four_hours(): void
    {
        $this->travelTo(Carbon::parse('2026-12-04 15:30:00'));
        $professor = $this->makeUser(Role::PROFESSOR);
        $colleague = $this->makeUser(Role::PROFESSOR);
        $admin = $this->makeUser(Role::ADMIN);
        $slot = $this->makeSlot($this->university, today()->subDay()->toDateString());
        $slot->responsibles()->attach([$professor->id, $colleague->id]);
        $otherSlot = $slot->replicate();
        $otherSlot->fill(['start_time' => '13:00', 'end_time' => '16:00'])->save();
        $otherSlot->responsibles()->attach($professor->id);
        $enrollment = $this->makeEnrollment($slot);
        $enrollment->update(['status' => ScheduleEnrollment::STATUS_MISSED]);

        $request = ['reason' => 'attendance_correction', 'details' => 'Corrigir a presença registrada.'];
        $this->actingAs($professor)->postJson(route('attendance.reopenings.store', $slot), $request)->assertCreated();
        $this->postJson(route('attendance.reopenings.store', $slot), $request)->assertUnprocessable();
        $this->getJson(route('attendance.students', $slot))
            ->assertJsonPath('editable', false)->assertJsonPath('reopening.status', 'pending');

        $pending = $this->actingAs($admin)->getJson(route('attendance.reopenings.index'))
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.start_time', '08:00')
            ->assertJsonPath('data.0.details', $request['details']);
        $id = $pending->json('data.0.id');

        $this->patchJson(route('attendance.reopenings.update', $id), ['decision' => 'approved'])->assertOk();
        $this->patchJson(route('attendance.reopenings.update', $id), ['decision' => 'rejected'])->assertConflict();
        $this->getJson(route('attendance.reopenings.index'))->assertJsonCount(0, 'data');

        $log = ActivityLog::query()
            ->where('model_type', AttendanceReopening::class)
            ->where('model_id', $id)
            ->where('action', ActivityActions::UPDATE)
            ->sole();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertEquals([
            'status' => ['old' => 'pending', 'new' => 'approved'],
            'reviewed_at' => ['old' => null, 'new' => now()->toDateTimeString()],
            'expires_at' => ['old' => null, 'new' => now()->addHours(24)->toDateTimeString()],
        ], $log->changes);

        $this->actingAs($colleague)->putJson(route('attendance.updateAttendance', $slot), [])->assertForbidden();
        $this->actingAs($professor)->putJson(route('attendance.updateAttendance', $otherSlot), [])->assertForbidden();
        $this->getJson(route('attendance.students', $slot))->assertOk()
            ->assertJsonPath('editable', true)->assertJsonPath('can_request_reopening', false)
            ->assertJsonPath('reopening.status', 'approved')
            ->assertJsonPath('reopening.expires_at', now()->addHours(24)->toIso8601String())
            ->assertJsonPath('students.0.attended', false);

        $this->getJson(route('attendance.dates', ['clinic' => $slot->clinic_id, 'period_id' => $slot->period_id]))
            ->assertJsonCount(2, 'dates')
            ->assertJsonPath('dates.0.label', '03/12/2026 · 08:00 às 12:00')
            ->assertJsonPath('dates.0.editable', true)
            ->assertJsonPath('dates.1.editable', false);

        $this->putJson(route('attendance.updateAttendance', $slot), [
            'revision' => $this->attendanceRevision($slot),
            'students' => [['id' => $enrollment->id, 'attended' => true]],
        ])->assertOk();
        $this->assertSame(ScheduleEnrollment::STATUS_ATTENDED, $enrollment->fresh()->status);

        $this->travelTo(now()->addHours(24));
        $this->putJson(route('attendance.updateAttendance', $slot), [])->assertForbidden();
        $this->getJson(route('attendance.students', $slot))->assertJsonPath('editable', false)
            ->assertJsonPath('reopening.status', 'expired')->assertJsonPath('can_request_reopening', true);
        $this->actingAs($admin)->getJson(route('attendance.reopenings.index', ['view' => 'history']))
            ->assertJsonPath('data.0.status', 'expired');
    }

    public function test_reopening_requests_require_a_responsible_professor_and_an_admin_of_the_same_university(): void
    {
        $this->freezeSecond();
        $professor = $this->makeUser(Role::PROFESSOR);
        $colleague = $this->makeUser(Role::PROFESSOR);
        $admin = $this->makeUser(Role::ADMIN);
        $otherAdmin = $this->makeUser(Role::ADMIN, University::factory()->create());
        $slot = $this->makeSlot($this->university, today()->subDay()->toDateString());
        $today = $this->makeSlot($this->university);
        $slot->responsibles()->attach($professor->id);
        $today->responsibles()->attach($professor->id);
        $request = ['reason' => 'other', 'details' => 'A ficha de presença foi corrigida.'];

        $this->actingAs($colleague)->postJson(route('attendance.reopenings.store', $slot), $request)->assertForbidden();
        $this->actingAs($professor)->postJson(route('attendance.reopenings.store', $today), $request)->assertForbidden();
        $this->postJson(route('attendance.reopenings.store', $slot), ['reason' => 'other'])
            ->assertUnprocessable()->assertJsonValidationErrors('details');
        $this->postJson(route('attendance.reopenings.store', $slot), $request)->assertCreated();
        $this->getJson(route('attendance.reopenings.index'))->assertForbidden();

        $id = $this->actingAs($admin)->getJson(route('attendance.reopenings.index'))->json('data.0.id');
        $this->getJson(route('attendance.reopenings.index', ['view' => 'invalid']))
            ->assertUnprocessable()->assertJsonValidationErrors('view');
        $this->patchJson(route('attendance.reopenings.update', $id), ['decision' => 'pending'])
            ->assertUnprocessable()->assertJsonValidationErrors('decision');
        $this->actingAs($otherAdmin)->getJson(route('attendance.reopenings.index'))->assertJsonCount(0, 'data');
        $this->patchJson(route('attendance.reopenings.update', $id), ['decision' => 'approved'])->assertNotFound();
        $this->actingAs($professor)->patchJson(route('attendance.reopenings.update', $id), ['decision' => 'approved'])->assertForbidden();
        $this->actingAs($admin)->patchJson(route('attendance.reopenings.update', $id), ['decision' => 'rejected'])->assertOk();

        $log = ActivityLog::query()
            ->where('model_type', AttendanceReopening::class)
            ->where('model_id', $id)
            ->where('action', ActivityActions::UPDATE)
            ->sole();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertEquals([
            'status' => ['old' => 'pending', 'new' => 'rejected'],
            'reviewed_at' => ['old' => null, 'new' => now()->toDateTimeString()],
        ], $log->changes);

        $this->actingAs($professor)->getJson(route('attendance.students', $slot))
            ->assertJsonPath('reopening.status', 'rejected')->assertJsonPath('editable', false);
        $this->postJson(route('attendance.reopenings.store', $slot), $request)->assertCreated();
    }

    public function test_saving_an_outdated_call_requires_reloading_the_same_session(): void
    {
        $professor = $this->makeUser(Role::PROFESSOR);
        $colleague = $this->makeUser(Role::PROFESSOR);
        $slot = $this->makeSlot($this->university);
        $slot->responsibles()->attach([$professor->id, $colleague->id]);
        $enrollment = $this->makeEnrollment($slot);
        $firstRevision = $this->actingAs($professor)->attendanceRevision($slot);
        $otherRevision = $this->actingAs($colleague)->attendanceRevision($slot);

        $this->actingAs($professor)->putJson(route('attendance.updateAttendance', $slot), [
            'revision' => $firstRevision,
            'students' => [['id' => $enrollment->id, 'attended' => true]],
        ])->assertOk();

        $this->actingAs($colleague)->putJson(route('attendance.updateAttendance', $slot), [
            'revision' => $otherRevision,
            'students' => [['id' => $enrollment->id, 'attended' => false]],
        ])->assertConflict();
        $this->assertSame(ScheduleEnrollment::STATUS_ATTENDED, $enrollment->fresh()->status);

        $this->putJson(route('attendance.updateAttendance', $slot), [
            'revision' => $this->attendanceRevision($slot),
            'students' => [['id' => $enrollment->id, 'attended' => false]],
        ])->assertOk();
        $this->assertSame(ScheduleEnrollment::STATUS_MISSED, $enrollment->fresh()->status);
    }

    private function attendanceRevision(ScheduleSlot $slot): string
    {
        return $this->getJson(route('attendance.students', $slot))->assertOk()->json('revision');
    }

    private function makeEnrollment(ScheduleSlot $slot): ScheduleEnrollment
    {
        $user = $this->makeUser(Role::STUDENT);

        $student = Student::query()->create([
            'university_id' => $this->university->id,
            'user_id' => $user->id,
            'person_id' => Person::query()->create([
                'university_id' => $this->university->id,
                'user_id' => $user->id,
                'name' => 'Aluno '.$user->id,
            ])->id,
            'registration' => 'RA'.$user->id,
        ]);

        return ScheduleEnrollment::query()->create([
            'schedule_slot_id' => $slot->id,
            'student_id' => $student->id,
            'status' => ScheduleEnrollment::STATUS_ACTIVE,
        ]);
    }

    private function makeUser(int $roleId, ?University $university = null): User
    {
        $user = User::factory()->create([
            'university_id' => ($university ?? $this->university)->id,
            'password' => Hash::make('password'),
        ]);

        $user->assignRole($roleId);

        return $user;
    }

    private function makeSlot(University $university, ?string $date = null): ScheduleSlot
    {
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
            'date' => $date ?? now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'available_slots' => 4,
        ]);
    }
}
