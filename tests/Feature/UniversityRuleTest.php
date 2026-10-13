<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\PrePatient;
use App\Models\Role;
use App\Models\University;
use App\Models\User;
use App\Validation\UniversityRule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class UniversityRuleTest extends TestCase
{
    use RefreshDatabase;

    private University $mine;

    private University $other;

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
                Role::query()->create(['id' => $id, 'name' => $name, 'slug' => $slug, 'guard_name' => 'web']);
            }
        });

        $this->mine = University::factory()->create();
        $this->other = University::factory()->create();

        $this->actingAs($this->makeUser($this->mine, Role::ADMIN));
    }

    public function test_exists_accepts_only_records_of_the_user_university(): void
    {
        $myPeriod = $this->makePeriod($this->mine);
        $otherPeriod = $this->makePeriod($this->other);

        $this->assertTrue($this->passes(UniversityRule::exists('periods'), $myPeriod->id));
        $this->assertFalse($this->passes(UniversityRule::exists('periods'), $otherPeriod->id));
    }

    public function test_exists_rejects_soft_deleted_records(): void
    {
        $period = $this->makePeriod($this->mine);
        $period->delete();

        $this->assertFalse($this->passes(UniversityRule::exists('periods'), $period->id));
    }

    public function test_exists_works_for_tables_without_soft_deletes(): void
    {
        $prePatient = PrePatient::query()->create([
            'university_id' => $this->mine->id,
            'name' => 'Pré-paciente',
            'biological_sex' => 'female',
            'patient_type' => 'adult',
        ]);

        $this->assertTrue($this->passes(UniversityRule::exists('pre_patients', softDeletes: false), $prePatient->id));
    }

    public function test_responsible_must_be_admin_or_professor_of_the_same_university(): void
    {
        $professor = $this->makeUser($this->mine, Role::PROFESSOR);
        $admin = $this->makeUser($this->mine, Role::ADMIN);
        $receptionist = $this->makeUser($this->mine, Role::RECEPTIONIST);
        $student = $this->makeUser($this->mine, Role::STUDENT);
        $otherProfessor = $this->makeUser($this->other, Role::PROFESSOR);

        $this->assertTrue($this->passes(UniversityRule::responsible(), $professor->id));
        $this->assertTrue($this->passes(UniversityRule::responsible(), $admin->id));
        $this->assertFalse($this->passes(UniversityRule::responsible(), $receptionist->id));
        $this->assertFalse($this->passes(UniversityRule::responsible(), $student->id));
        $this->assertFalse($this->passes(UniversityRule::responsible(), $otherProfessor->id));
    }

    private function passes(mixed $rule, int $value): bool
    {
        return Validator::make(['id' => $value], ['id' => [$rule]])->passes();
    }

    private function makeUser(University $university, int $roleId): User
    {
        $user = User::factory()->create([
            'university_id' => $university->id,
            'password' => Hash::make('password'),
        ]);

        $user->assignRole($roleId);

        return $user;
    }

    private function makePeriod(University $university): Period
    {
        return Period::query()->create([
            'university_id' => $university->id,
            'academic_year' => fake()->unique()->numberBetween(1, 9),
            'semester' => 1,
            'calendar_year' => (int) now()->year,
        ]);
    }
}
