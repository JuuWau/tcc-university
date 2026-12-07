<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\Permission;
use App\Models\Person;
use App\Models\Student;
use App\Models\University;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentTableCalendarYearFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_calendar_year_filters_the_current_period_and_combines_with_the_period_filter(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('students.view', 'web'));
        $earlier = $this->createPeriod($user->university_id, 2, 2025);
        $later = $this->createPeriod($user->university_id, 2, 2026);
        $thirdYear = $this->createPeriod($user->university_id, 3, 2026);
        $foreign = $this->createPeriod(University::factory()->create()->id, 2, 2026);

        $first = $this->createStudent($earlier, 'RA-01');
        $second = $this->createStudent($later, 'RA-02');
        $third = $this->createStudent($thirdYear, 'RA-03');
        $second->periods()->attach($earlier->id, [
            'started_at' => '2025-02-01',
            'ended_at' => '2025-12-20',
            'is_current' => false,
        ]);
        $this->createStudent($foreign, 'RA-04');

        $this->actingAs($user)
            ->getJson(route('students.table', ['calendar_year' => 2026, 'sort_field' => 'registration', 'sort_dir' => 'asc']))
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $second->id)
            ->assertJsonPath('data.1.id', $third->id);

        $this->getJson(route('students.table', ['calendar_year' => 2025]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $first->id);

        $this->getJson(route('students.table', ['calendar_year' => 2026, 'period_id' => $later->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $second->id);

        $this->getJson(route('students.table', ['calendar_year' => 2026, 'period_id' => $earlier->id]))
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson(route('students.table', ['period_id' => $thirdYear->id]))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $third->id);

        $this->getJson(route('students.table', ['calendar_year' => 'inválido']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('calendar_year');
    }

    private function createPeriod(int $universityId, int $academicYear, int $calendarYear): Period
    {
        return Period::query()->create([
            'university_id' => $universityId,
            'academic_year' => $academicYear,
            'calendar_year' => $calendarYear,
            'semester' => 1,
        ]);
    }

    private function createStudent(Period $period, string $registration): Student
    {
        $user = User::factory()->create(['university_id' => $period->university_id]);
        $person = Person::query()->create([
            'university_id' => $period->university_id,
            'user_id' => $user->id,
            'name' => 'Estudante '.$registration,
        ]);
        $student = Student::query()->create([
            'university_id' => $period->university_id,
            'user_id' => $user->id,
            'person_id' => $person->id,
            'registration' => $registration,
        ]);
        $student->periods()->attach($period->id, ['started_at' => now(), 'is_current' => true]);

        return $student;
    }
}
