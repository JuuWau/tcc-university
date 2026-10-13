<?php

namespace App\Http\Requests;

use App\Validation\UniversityRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientRequest extends FormRequest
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
        return [
            'code' => ['required', 'string', 'max:50', UniversityRule::unique('patients', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', UniversityRule::exists('students')],
            'cpf' => ['nullable', 'string', 'max:14', UniversityRule::unique('patients', 'cpf')],
            'phone' => ['nullable', 'string', 'max:20'],
            'birth_date' => ['nullable', 'date'],
            'cep' => ['nullable', 'string', 'max:9'],
            'street' => ['nullable', 'string', 'max:100'],
            'number' => ['nullable', 'string', 'max:10'],
            'neighborhood' => ['nullable', 'string', 'max:50'],
            'city' => ['nullable', 'string', 'max:50'],
            'state' => ['nullable', 'string', 'max:2'],
            'complement' => ['nullable', 'string', 'max:50'],
            'patient_type' => ['required', 'string', 'max:50'],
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
