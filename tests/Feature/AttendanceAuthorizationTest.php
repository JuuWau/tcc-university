<?php

namespace Tests\Feature;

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

    public function test_attendance_only_accepts_enrollments_of_the_slot(): void
    {
        $admin = $this->makeUser(Role::ADMIN);
        $slot = $this->makeSlot($this->university);
        $otherSlotEnrollment = $this->makeEnrollment($this->makeSlot($this->university));

        $this->actingAs($admin)
            ->putJson(route('attendance.updateAttendance', $slot), [
                'students' => [['id' => $otherSlotEnrollment->id, 'attended' => true]],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('students.0.id');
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

    private function makeUser(int $roleId): User
    {
        $user = User::factory()->create([
            'university_id' => $this->university->id,
            'password' => Hash::make('password'),
        ]);

        $user->assignRole($roleId);

        return $user;
    }

    private function makeSlot(University $university): ScheduleSlot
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
            'date' => now()->toDateString(),
            'start_time' => '08:00',
            'end_time' => '12:00',
            'available_slots' => 4,
        ]);
    }
}
