<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\Period;
use App\Models\Person;
use App\Models\PrePatient;
use App\Models\Role;
use App\Models\Student;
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

    public function test_unique_is_scoped_to_the_user_university(): void
    {
        $this->makePatient($this->mine, '111.111.111-11');
        $this->makePatient($this->other, '222.222.222-22');

        $rule = fn () => UniversityRule::unique('patients', 'cpf');

        $this->assertFalse(Validator::make(['cpf' => '111.111.111-11'], ['cpf' => [$rule()]])->passes());
        $this->assertTrue(Validator::make(['cpf' => '222.222.222-22'], ['cpf' => [$rule()]])->passes());
    }

    public function test_same_patient_cpf_and_code_can_exist_in_different_universities(): void
    {
        $this->makePatient($this->mine, '333.333.333-33', 'A-0001');
        $this->makePatient($this->other, '333.333.333-33', 'A-0001');

        $this->assertSame(2, Patient::query()->withoutGlobalScopes()->where('cpf', '333.333.333-33')->count());
    }

    public function test_student_registration_is_unique_per_university(): void
    {
        $this->makeStudent($this->mine, 'RA-100');
        $this->makeStudent($this->other, 'RA-200');

        $rule = fn () => UniversityRule::unique('students', 'registration');

        $this->assertFalse(Validator::make(['registration' => 'RA-100'], ['registration' => [$rule()]])->passes());
        $this->assertTrue(Validator::make(['registration' => 'RA-200'], ['registration' => [$rule()]])->passes());

        $this->makeStudent($this->other, 'RA-100');
        $this->assertSame(2, Student::query()->withoutGlobalScopes()->where('registration', 'RA-100')->count());
    }

    private function makeStudent(University $university, string $registration): Student
    {
        $user = $this->makeUser($university, Role::STUDENT);

        return Student::query()->withoutGlobalScopes()->create([
            'university_id' => $university->id,
            'user_id' => $user->id,
            'person_id' => Person::query()->withoutGlobalScopes()->create([
                'university_id' => $university->id,
                'user_id' => $user->id,
                'name' => 'Aluno '.$user->id,
            ])->id,
            'registration' => $registration,
        ]);
    }

    private function makePatient(University $university, string $cpf, ?string $code = null): Patient
    {
        return Patient::query()->withoutGlobalScopes()->create([
            'university_id' => $university->id,
            'name' => 'Paciente',
            'cpf' => $cpf,
            'patient_type' => 'adult',
            'code' => $code ?? 'A-'.fake()->unique()->numerify('####'),
            'status' => Patient::STATUS_ATIVO,
        ]);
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
