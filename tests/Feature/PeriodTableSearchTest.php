<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\Permission;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodTableSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_accepts_period_labels_and_numeric_terms(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('periods.view'));

        $fifthYearFirst = $this->createPeriod($user->university_id, 5, 1, 2025);
        $fifthYearSecond = $this->createPeriod($user->university_id, 5, 2, 2026);
        $fourthYearSecond = $this->createPeriod($user->university_id, 4, 2, 2026);
        $this->createPeriod(University::factory()->create()->id, 5, 2, 2026);

        $cases = [
            '5 ano' => [$fifthYearSecond->id, $fifthYearFirst->id],
            '5º ANO' => [$fifthYearSecond->id, $fifthYearFirst->id],
            '5°ano' => [$fifthYearSecond->id, $fifthYearFirst->id],
            '2 semestre' => [$fifthYearSecond->id, $fourthYearSecond->id],
            2026 => [$fifthYearSecond->id, $fourthYearSecond->id],
            $fifthYearSecond->label => [$fifthYearSecond->id],
            '2 ano' => [],
        ];

        $this->actingAs($user);

        foreach ($cases as $search => $ids) {
            $response = $this->getJson(route('periods.table', [
                'search' => $search,
                'sort_field' => 'academic_year',
                'sort_dir' => 'desc',
            ]))->assertOk();

            $this->assertSame($ids, array_column($response->json('data'), 'id'), "Busca por {$search}");
            $response->assertJsonPath('meta.total', count($ids));
        }
    }

    private function createPeriod(int $universityId, int $academicYear, int $semester, int $calendarYear): Period
    {
        return Period::query()->create([
            'university_id' => $universityId,
            'academic_year' => $academicYear,
            'semester' => $semester,
            'calendar_year' => $calendarYear,
        ]);
    }
}
