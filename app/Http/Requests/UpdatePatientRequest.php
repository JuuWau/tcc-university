<?php

namespace App\Http\Requests;

use App\Models\Patient;
use App\Validation\UniversityRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePatientRequest extends FormRequest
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
            'code' => ['sometimes', 'string', 'max:50', UniversityRule::unique('patients', 'code')->ignore($patientId)],
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'cpf' => ['nullable', 'string', 'max:14', UniversityRule::unique('patients', 'cpf')->ignore($patientId)],
            'birth_date' => ['nullable', 'date'],
            'cep' => ['nullable', 'string', 'max:9'],
            'street' => ['nullable', 'string', 'max:100'],
            'number' => ['nullable', 'string', 'max:10'],
            'neighborhood' => ['nullable', 'string', 'max:50'],
            'city' => ['nullable', 'string', 'max:50'],
            'state' => ['nullable', 'string', 'max:2'],
            'complement' => ['nullable', 'string', 'max:50'],
            'patient_type' => ['sometimes', 'string', 'max:50'],
            'biological_sex' => ['required', 'string', Rule::in(['male', 'female'])],
        ];
    }

    public function messages(): array
    {
        return [
            'cpf.unique' => 'Este CPF já está cadastrado.',
        ];
    }
}
