<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\Permission;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportPeriodFiltersTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_initially_return_only_distinct_calendar_years_for_the_university(): void
    {
        $user = User::factory()->create();
        $this->createPeriod($user->university_id, 2025);
        $this->createPeriod($user->university_id, 2026);
        $this->createPeriod($user->university_id, 2026, 2);
        $this->createPeriod(University::factory()->create()->id, 2027);

        $this->actingAs($user)->withoutVite();

        $reports = [
            'appointments' => 'appointments-reports.view',
            'clinics' => 'clinics-reports.view',
            'students' => 'students-reports.view',
            'students-performance' => 'students-performance-reports.view',
        ];

        foreach ($reports as $report => $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission));

            $this->get("/reports/{$report}")
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('filters.calendar_years', [2026, 2025])
                    ->missing('filters.periods'));
        }
    }

    public function test_period_options_can_be_filtered_by_calendar_year(): void
    {
        $user = User::factory()->create();
        $olderPeriod = $this->createPeriod($user->university_id, 2025);
        $firstSemester = $this->createPeriod($user->university_id, 2026);
        $secondSemester = $this->createPeriod($user->university_id, 2026, 2);
        $this->createPeriod(University::factory()->create()->id, 2026);

        $this->actingAs($user)
            ->getJson(route('periods.options', ['calendar_year' => 2026]))
            ->assertOk()
            ->assertExactJson(['data' => [
                ['value' => $secondSemester->id, 'label' => $secondSemester->label],
                ['value' => $firstSemester->id, 'label' => $firstSemester->label],
            ]]);

        $this->getJson(route('periods.options'))
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.value', $olderPeriod->id);

        $this->getJson(route('periods.options', ['calendar_year' => 'inválido']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('calendar_year');
    }

    private function createPeriod(int $universityId, int $calendarYear, int $semester = 1): Period
    {
        return Period::query()->create([
            'university_id' => $universityId,
            'calendar_year' => $calendarYear,
            'academic_year' => 3,
            'semester' => $semester,
        ]);
    }
}
