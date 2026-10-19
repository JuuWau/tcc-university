<?php

namespace Tests\Feature;

use App\Constants\ActivityModules;
use App\Models\ActivityLog;
use App\Models\ClinicalEvaluation;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Person;
use App\Models\Procedure;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicalEvaluationTest extends TestCase
{
    use RefreshDatabase;

    private University $university;

    protected function setUp(): void
    {
        parent::setUp();

        Role::unguarded(function () {
            foreach (
                [
                    Role::ADMIN => ['Admin', 'admin'],
                    Role::STUDENT => ['Student', 'student'],
                    Role::RECEPTIONIST => ['Recepção', 'recepcionist'],
                    Role::PROFESSOR => ['Professor', 'professor'],
                ] as $id => [$name, $slug]
            ) {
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

    public function test_permissions_required_by_evaluation_routes_exist(): void
    {
        $this->assertTrue(
            Permission::query()->where('name', 'patients.personal-page.viewEvaluations')->exists()
        );
        $this->assertTrue(
            Permission::query()->where('name', 'patients.personal-page.manageEvaluations')->exists()
        );
    }

    public function test_student_creates_evaluation_for_own_patient(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $procedure = $this->makeProcedure();

        $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), [
                'complaint' => 'Dor no dente 16',
                'history' => 'Piora com frio',
                'medications' => 'Losartana',
                'allergies' => null,
                'notes' => null,
                'items' => [
                    [
                        'procedure_id' => $procedure->id,
                        'tooth' => '16',
                        'note' => 'Cárie oclusal',
                    ],
                    [
                        'procedure_id' => $procedure->id,
                        'tooth' => null,
                        'note' => null,
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('evaluation.status', ClinicalEvaluation::STATUS_DRAFT)
            ->assertJsonPath('evaluation.items.0.tooth', '16')
            ->assertJsonPath('evaluation.items.0.procedure.name', 'Restauração')
            ->assertJsonPath('evaluation.items.1.tooth', null);

        $this->assertDatabaseHas('clinical_evaluations', [
            'patient_id' => $patient->id,
            'user_id' => $student->user->id,
            'status' => ClinicalEvaluation::STATUS_DRAFT,
            'complaint' => 'Dor no dente 16',
        ]);

        $this->assertTrue(
            ActivityLog::query()
                ->where('model_type', Patient::class)
                ->where('model_id', $patient->id)
                ->where('module', ActivityModules::PATIENTS)
                ->where('action', 'create')
                ->exists()
        );
    }

    public function test_new_evaluation_can_copy_previous_anamnesis_and_start_without_items(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);

        $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), [
                'complaint' => 'Queixa anterior',
                'history' => 'História anterior',
                'medications' => 'Losartana',
                'allergies' => 'Nega',
                'notes' => 'Controlada',
                'items' => [],
            ])
            ->assertOk()
            ->assertJsonPath('evaluation.complaint', 'Queixa anterior')
            ->assertJsonPath('evaluation.items', []);
    }

    public function test_student_cannot_create_evaluation_for_another_students_patient(): void
    {
        $owner = $this->makeStudent();
        $other = $this->makeStudent();
        $patient = $this->makePatient($owner);

        $this->actingAs($other->user)
            ->postJson(route('patients.evaluations.store', $patient), $this->payload())
            ->assertForbidden();
    }

    public function test_professor_can_list_but_cannot_change_evaluations(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $professor = $this->makeUser(Role::PROFESSOR);

        $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), $this->payload())
            ->assertOk();

        $this->actingAs($professor)
            ->getJson(route('patients.evaluations.index', $patient))
            ->assertOk()
            ->assertJsonCount(1, 'evaluations');

        $this->actingAs($professor)
            ->postJson(route('patients.evaluations.store', $patient), $this->payload())
            ->assertForbidden();
    }

    public function test_completed_evaluation_cannot_be_changed(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $procedure = $this->makeProcedure();

        $created = $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), [
                ...$this->payload(),
                'items' => [
                    [
                        'procedure_id' => $procedure->id,
                        'tooth' => '11',
                        'note' => null,
                    ],
                ],
            ])
            ->assertOk()
            ->json('evaluation.id');

        $this->actingAs($student->user)
            ->putJson(route('patients.evaluations.update', [$patient, $created]), [
                ...$this->payload(),
                'items' => [
                    [
                        'procedure_id' => $procedure->id,
                        'tooth' => '11',
                        'note' => null,
                    ],
                ],
                'complete' => true,
            ])
            ->assertOk()
            ->assertJsonPath('evaluation.status', ClinicalEvaluation::STATUS_COMPLETED);

        $this->actingAs($student->user)
            ->putJson(route('patients.evaluations.update', [$patient, $created]), [
                ...$this->payload(),
                'complaint' => 'Texto novo',
                'items' => [],
                'complete' => false,
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('clinical_evaluations', [
            'id' => $created,
            'complaint' => 'Dor ao mastigar',
            'status' => ClinicalEvaluation::STATUS_COMPLETED,
        ]);
    }

    public function test_completing_requires_a_complaint(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);

        $created = $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), [
                ...$this->payload(),
                'complaint' => null,
            ])
            ->assertOk()
            ->json('evaluation.id');

        $this->actingAs($student->user)
            ->putJson(route('patients.evaluations.update', [$patient, $created]), [
                ...$this->payload(),
                'complaint' => null,
                'complete' => true,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('complaint');
    }

    public function test_tooth_and_procedure_must_belong_to_the_university(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $foreignUniversity = University::factory()->create();
        $foreignProcedure = $this->makeProcedure($foreignUniversity);

        $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), [
                ...$this->payload(),
                'items' => [
                    [
                        'procedure_id' => $foreignProcedure->id,
                        'tooth' => '99',
                        'note' => null,
                    ],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.procedure_id', 'items.0.tooth']);
    }

    public function test_duplicate_procedure_on_the_same_tooth_is_rejected(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $procedure = $this->makeProcedure();

        $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), [
                ...$this->payload(),
                'items' => [
                    ['procedure_id' => $procedure->id, 'tooth' => '21', 'note' => null],
                    ['procedure_id' => $procedure->id, 'tooth' => '21', 'note' => 'de novo'],
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.1.procedure_id');
    }

    public function test_student_can_delete_a_draft_evaluation(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $procedure = $this->makeProcedure();

        $created = $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), [
                ...$this->payload(),
                'items' => [
                    [
                        'procedure_id' => $procedure->id,
                        'tooth' => '16',
                        'note' => null,
                    ],
                ],
            ])
            ->assertOk()
            ->json('evaluation.id');

        $this->actingAs($student->user)
            ->deleteJson(route('patients.evaluations.destroy', [$patient, $created]))
            ->assertOk()
            ->assertJsonPath('message', 'Avaliação removida com sucesso');

        $this->assertSoftDeleted('clinical_evaluations', ['id' => $created]);
        $this->assertSoftDeleted('clinical_evaluation_items', [
            'clinical_evaluation_id' => $created,
        ]);

        $this->assertTrue(
            ActivityLog::query()
                ->where('model_type', Patient::class)
                ->where('model_id', $patient->id)
                ->where('module', ActivityModules::PATIENTS)
                ->where('action', 'delete')
                ->exists()
        );
    }

    public function test_completed_evaluation_cannot_be_deleted(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);

        $created = $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), $this->payload())
            ->assertOk()
            ->json('evaluation.id');

        $this->actingAs($student->user)
            ->putJson(route('patients.evaluations.update', [$patient, $created]), [
                ...$this->payload(),
                'complete' => true,
            ])
            ->assertOk();

        $this->actingAs($student->user)
            ->deleteJson(route('patients.evaluations.destroy', [$patient, $created]))
            ->assertForbidden();

        $this->assertDatabaseHas('clinical_evaluations', [
            'id' => $created,
            'status' => ClinicalEvaluation::STATUS_COMPLETED,
            'deleted_at' => null,
        ]);
    }

    public function test_professor_cannot_delete_an_evaluation(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $professor = $this->makeUser(Role::PROFESSOR);

        $created = $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), $this->payload())
            ->assertOk()
            ->json('evaluation.id');

        $this->actingAs($professor)
            ->deleteJson(route('patients.evaluations.destroy', [$patient, $created]))
            ->assertForbidden();
    }

    public function test_evaluation_from_another_patient_cannot_be_deleted(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $other = $this->makePatient($student);

        $created = $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), $this->payload())
            ->assertOk()
            ->json('evaluation.id');

        $this->actingAs($student->user)
            ->deleteJson(route('patients.evaluations.destroy', [$other, $created]))
            ->assertNotFound();
    }

    public function test_student_cannot_change_another_students_draft(): void
    {
        $owner = $this->makeStudent();
        $other = $this->makeStudent();
        $patient = $this->makePatient($owner);
        $other->patients()->attach($patient->id);

        $created = $this->actingAs($owner->user)
            ->postJson(route('patients.evaluations.store', $patient), $this->payload())
            ->assertOk()
            ->assertJsonPath('evaluation.can_manage', true)
            ->json('evaluation.id');

        $this->actingAs($other->user)
            ->getJson(route('patients.evaluations.index', $patient))
            ->assertOk()
            ->assertJsonPath('evaluations.0.can_manage', false);

        $this->actingAs($other->user)
            ->putJson(route('patients.evaluations.update', [$patient, $created]), [
                ...$this->payload(),
                'complaint' => 'Texto novo',
                'complete' => false,
            ])
            ->assertForbidden();

        $this->actingAs($other->user)
            ->deleteJson(route('patients.evaluations.destroy', [$patient, $created]))
            ->assertForbidden();
    }

    public function test_admin_can_edit_and_delete_any_evaluation(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $admin = $this->makeUser(Role::ADMIN);
        $procedure = $this->makeProcedure();

        $created = $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), $this->payload())
            ->assertOk()
            ->json('evaluation.id');

        $this->actingAs($student->user)
            ->putJson(route('patients.evaluations.update', [$patient, $created]), [
                ...$this->payload(),
                'complete' => true,
            ])
            ->assertOk();

        $this->actingAs($admin)
            ->putJson(route('patients.evaluations.update', [$patient, $created]), [
                ...$this->payload(),
                'complaint' => 'Queixa ajustada pelo admin',
                'items' => [
                    [
                        'procedure_id' => $procedure->id,
                        'tooth' => '16',
                        'note' => null,
                    ],
                ],
                'complete' => false,
            ])
            ->assertOk()
            ->assertJsonPath('evaluation.status', ClinicalEvaluation::STATUS_COMPLETED)
            ->assertJsonPath('evaluation.complaint', 'Queixa ajustada pelo admin')
            ->assertJsonPath('evaluation.can_manage', true);

        $this->actingAs($admin)
            ->deleteJson(route('patients.evaluations.destroy', [$patient, $created]))
            ->assertOk();

        $this->assertSoftDeleted('clinical_evaluations', ['id' => $created]);
    }

    public function test_receptionist_can_only_view_evaluations(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $receptionist = $this->makeUser(Role::RECEPTIONIST);

        $created = $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), $this->payload())
            ->assertOk()
            ->json('evaluation.id');

        $this->actingAs($receptionist)
            ->getJson(route('patients.evaluations.index', $patient))
            ->assertOk()
            ->assertJsonPath('evaluations.0.can_manage', false);

        $this->actingAs($receptionist)
            ->postJson(route('patients.evaluations.store', $patient), $this->payload())
            ->assertForbidden();

        $this->actingAs($receptionist)
            ->putJson(route('patients.evaluations.update', [$patient, $created]), [
                ...$this->payload(),
                'complete' => false,
            ])
            ->assertForbidden();

        $this->actingAs($receptionist)
            ->deleteJson(route('patients.evaluations.destroy', [$patient, $created]))
            ->assertForbidden();
    }

    public function test_evaluations_are_paginated_with_the_newest_first(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);

        foreach (range(1, 6) as $number) {
            $this->actingAs($student->user)
                ->postJson(route('patients.evaluations.store', $patient), [
                    ...$this->payload(),
                    'complaint' => 'Queixa ' . $number,
                ])
                ->assertOk();
        }

        $this->actingAs($student->user)
            ->getJson(route('patients.evaluations.index', [
                'patient' => $patient,
                'per_page' => 5,
            ]))
            ->assertOk()
            ->assertJsonCount(5, 'evaluations')
            ->assertJsonPath('evaluations.0.complaint', 'Queixa 6')
            ->assertJsonPath('meta.total', 6)
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('latest.complaint', 'Queixa 6');

        $this->actingAs($student->user)
            ->getJson(route('patients.evaluations.index', [
                'patient' => $patient,
                'page' => 2,
                'per_page' => 5,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'evaluations')
            ->assertJsonPath('evaluations.0.complaint', 'Queixa 1')
            ->assertJsonPath('meta.current_page', 2);
    }

    public function test_evaluation_from_another_patient_is_not_found(): void
    {
        $student = $this->makeStudent();
        $patient = $this->makePatient($student);
        $other = $this->makePatient($student);

        $created = $this->actingAs($student->user)
            ->postJson(route('patients.evaluations.store', $patient), $this->payload())
            ->assertOk()
            ->json('evaluation.id');

        $this->actingAs($student->user)
            ->putJson(route('patients.evaluations.update', [$other, $created]), [
                ...$this->payload(),
                'complete' => false,
            ])
            ->assertNotFound();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'complaint' => 'Dor ao mastigar',
            'history' => null,
            'medications' => null,
            'allergies' => null,
            'notes' => null,
            'items' => [],
        ];
    }

    private function makeUser(int $roleId): User
    {
        $user = User::factory()->create(['university_id' => $this->university->id]);
        $user->assignRole($roleId);

        Person::query()->create([
            'university_id' => $this->university->id,
            'user_id' => $user->id,
            'name' => 'Usuário ' . $user->id,
        ]);

        return $user;
    }

    private function makeStudent(): Student
    {
        $user = $this->makeUser(Role::STUDENT);

        return Student::query()->create([
            'university_id' => $this->university->id,
            'user_id' => $user->id,
            'person_id' => $user->person->id,
            'registration' => 'RA' . $user->id,
        ])->load('user');
    }

    private function makePatient(Student $student): Patient
    {
        $patient = Patient::query()->create([
            'university_id' => $this->university->id,
            'name' => 'Paciente ' . fake()->unique()->numerify('####'),
            'patient_type' => 'adult',
            'code' => 'A-' . fake()->unique()->numerify('####'),
            'status' => Patient::STATUS_ATIVO,
        ]);

        $student->patients()->attach($patient->id);

        return $patient;
    }

    private function makeProcedure(?University $university = null): Procedure
    {
        $university ??= $this->university;

        $specialty = Specialty::query()->create([
            'university_id' => $university->id,
            'name' => 'Dentística ' . $university->id,
        ]);

        return Procedure::query()->create([
            'university_id' => $university->id,
            'specialty_id' => $specialty->id,
            'name' => 'Restauração',
        ]);
    }
}
