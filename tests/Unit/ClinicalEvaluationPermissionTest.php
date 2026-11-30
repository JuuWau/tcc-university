<?php

namespace Tests\Unit;

use App\Models\ClinicalEvaluation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClinicalEvaluationPermissionTest extends TestCase
{
    private const STUDENT_ID = 10;

    #[DataProvider('studentEvaluationCases')]
    public function test_student_can_manage_only_their_own_draft_evaluation(
        int $authorId,
        string $status,
        bool $canManage,
    ): void {
        $studentRole = new Role;
        $studentRole->id = Role::STUDENT;

        $student = new User;
        $student->id = self::STUDENT_ID;
        $student->setRelation('roles', new Collection([$studentRole]));

        $evaluation = new ClinicalEvaluation([
            'user_id' => $authorId,
            'status' => $status,
        ]);

        $this->assertSame($canManage, $evaluation->canBeManagedBy($student));
    }

    public static function studentEvaluationCases(): array
    {
        return [
            'own draft' => [self::STUDENT_ID, ClinicalEvaluation::STATUS_DRAFT, true],
            'draft by another student' => [20, ClinicalEvaluation::STATUS_DRAFT, false],
            'own completed evaluation' => [self::STUDENT_ID, ClinicalEvaluation::STATUS_COMPLETED, false],
        ];
    }
}
