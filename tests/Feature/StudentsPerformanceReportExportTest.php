<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Database\Seeders\DemoScenarioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class StudentsPerformanceReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_requires_a_clinic_schedule_enrollment_but_no_appointments(): void
    {
        $this->seed(DemoScenarioSeeder::class);

        $admin = User::where('email', 'admin@demo.acadent.test')->firstOrFail();
        $enrolled = Student::where('registration', '900005')->firstOrFail();
        $unenrolled = Student::where('registration', '900006')->firstOrFail();
        $withdrawn = Student::where('registration', '900012')->firstOrFail();
        $slot = $enrolled->currentPeriod->period->scheduleSlots()->firstOrFail();

        $slot->enrollments()->create(['student_id' => $enrolled->id]);
        $slot->enrollments()->create(['student_id' => $withdrawn->id])->delete();

        $rows = collect($this->actingAs($admin)
            ->getJson(route('reports.students.performance.data', ['per_page' => 100]))
            ->assertOk()
            ->json('students.data'));

        $this->assertNotContains($unenrolled->id, $rows->pluck('id'));
        $this->assertNotContains($withdrawn->id, $rows->pluck('id'));

        $row = $rows->where('id', $enrolled->id)
            ->where('clinic_id', $slot->clinic_id)
            ->firstWhere('period_id', $slot->period_id);
        $this->assertNotNull($row);
        $this->assertEquals(0, $row['total_appointments']);
    }

    public function test_export_loads_current_periods_in_a_batch(): void
    {
        $this->seed(DemoScenarioSeeder::class);
        $admin = User::where('email', 'admin@demo.acadent.test')->firstOrFail();
        $student = Student::where('registration', '900001')->firstOrFail();
        $expectedPeriod = $student->currentPeriod->period->label;

        DB::enableQueryLog();
        try {
            $response = $this->actingAs($admin)
                ->get(route('reports.students.performance.export'))
                ->assertOk()
                ->assertDownload('relatorio-performance-clinica-estudantes.xlsx');
            $queries = array_column(DB::getQueryLog(), 'query');
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        $file = $response->baseResponse->getFile()->getPathname();
        try {
            $sheet = IOFactory::load($file)->getActiveSheet()->toArray();
        } finally {
            unlink($file);
        }

        $row = collect($sheet)->first(fn (array $values) => (string) $values[1] === $student->registration);
        $this->assertNotNull($row);
        $this->assertSame($expectedPeriod, $row[3]);
        $this->assertNotContains('900006', array_map('strval', array_column($sheet, 1)));
        $this->assertCount(1, array_filter($queries, fn (string $sql) => str_contains($sql, 'from "student_periods"')));
        $this->assertCount(1, array_filter($queries, fn (string $sql) => str_contains($sql, 'from "periods"')));
    }
}
