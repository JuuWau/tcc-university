<?php

namespace App\Http\Requests;

use App\Constants\StudentPeriodExitReasons;
use App\Validation\UniversityRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentAcademicDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'registration' => [
                'required',
                'string',
                'max:255',
                UniversityRule::unique('students', 'registration')
                    ->ignore($this->route('student')),
            ],
            'period' => [
                'required',
                'integer',
                UniversityRule::exists('periods'),
            ],
            'period_change_reason' => ['nullable', 'string', Rule::in(array_keys(StudentPeriodExitReasons::LABELS))],
        ];
    }

    public function messages(): array
    {
        return [
            'registration.required' => 'Registro acadêmico é obrigatório.',
            'registration.max' => 'Registro acadêmico não pode ter mais de 255 caracteres.',
            'registration.unique' => 'Registro acadêmico já está em uso.',
            'period.required' => 'Período é obrigatório.',
            'period.exists' => 'Período selecionado é inválido.',
            'period_change_reason.in' => 'Selecione um motivo válido para a mudança de período.',
        ];
    }
}
