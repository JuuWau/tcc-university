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
        $this->assertCount(1, array_filter($queries, fn (string $sql) => str_contains($sql, 'from "student_periods"')));
        $this->assertCount(1, array_filter($queries, fn (string $sql) => str_contains($sql, 'from "periods"')));
    }
}
