<?php

namespace App\Http\Requests;

use App\Models\Patient;
use App\Validation\UniversityRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePatientStudentDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $patient = $this->route('patient');
        $patientId = $patient instanceof Patient ? $patient->id : $patient;

        return [
            'code' => ['required', 'string', 'max:20', UniversityRule::unique('patients', 'code')->ignore($patientId)],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', UniversityRule::exists('students')],
            'status' => ['required', 'string', 'in:ativo,inativo,tratamento,pausa_tratamento,abandono,concluido,transferencia'],
        ];
    }
}
