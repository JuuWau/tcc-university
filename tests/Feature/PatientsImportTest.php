<?php

namespace Tests\Feature;

use App\Imports\PatientsImport;
use App\Models\PatientImport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PatientsImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_classifies_patients_from_the_category_or_sheet_name(): void
    {
        $user = User::factory()->create();
        $import = PatientImport::create([
            'user_id' => $user->id,
            'file' => 'pacientes.xlsx',
            'status' => 'processing',
        ]);

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->setTitle('Adulto')->fromArray([
            [null, 'Pacientes', 'Código', 'Telefone', 'Gênero'],
            [' Adulto ', 'Paciente A', 'A-0001', null, 'F'],
            [null, 'Paciente B', 'A-0002', null, 'M'],
            ['ADULT', 'Paciente C', 'A-0003', null, 'F'],
        ]);
        $spreadsheet->createSheet()->setTitle('Pediatria')->fromArray([
            ['Clínica', 'Pacientes', 'Código', 'Gênero'],
            ['Pediatria', 'Paciente D', 'P-0001', 'F'],
        ]);
        $spreadsheet->createSheet()->setTitle('Geral')->fromArray([
            ['Pacientes', 'Código', 'Gênero', 'Tipo de paciente'],
            ['Paciente E', 'P-0002', 'M', 'Pediátrica'],
            ['Paciente F', 'A-0004', 'F', 'Adulto'],
            ['Paciente G', 'X-0001', 'F', 'Outro'],
        ]);

        $file = tmpfile();
        $path = stream_get_meta_data($file)['uri'];

        try {
            (new Xlsx($spreadsheet))->save($path);

            Excel::queueImport(
                new PatientsImport($import, $user->university_id, $spreadsheet->getSheetNames()),
                $path,
                null,
                ExcelFormat::XLSX,
            );
        } finally {
            fclose($file);
        }

        foreach (['A-0001', 'A-0002', 'A-0003', 'A-0004'] as $code) {
            $this->assertDatabaseHas('patients', [
                'university_id' => $user->university_id,
                'code' => $code,
                'patient_type' => 'adult',
            ]);
        }

        foreach (['P-0001', 'P-0002'] as $code) {
            $this->assertDatabaseHas('patients', [
                'university_id' => $user->university_id,
                'code' => $code,
                'patient_type' => 'pediatrics',
            ]);
        }

        $this->assertDatabaseMissing('patients', ['code' => 'X-0001']);
        $import->refresh();
        $this->assertSame('completed', $import->status);
        $this->assertSame(6, $import->imported);
        $this->assertSame(1, $import->failed);
        $this->assertSame('tipo de paciente inválido ou ausente', $import->errors[0]['message']);
    }
}
