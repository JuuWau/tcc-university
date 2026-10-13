<?php

namespace App\Http\Requests;

use App\Validation\UniversityRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePeriodRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'academic_year' => ['required', 'integer', 'digits:1', Rule::unique('periods')
                ->where(
                    fn ($q) => $q->where('university_id', $this->user()->university_id)
                        ->where('semester', $this->semester)
                        ->where('calendar_year', $this->calendar_year)
                ), ],
            'semester' => ['required', 'integer', 'digits:1'],
            'calendar_year' => ['required', 'integer', 'digits:4'],
            'specialties' => ['required', 'array', 'min:1'],
            'specialties.*' => ['integer', UniversityRule::exists('specialties')],
        ];
    }

    public function messages(): array
    {
        return [
            'academic_year.unique' => 'Já existe um período com este ano acadêmico, semestre e ano calendário.',
            'academic_year.required' => 'O ano acadêmico é obrigatório.',
            'academic_year.digits' => 'O ano acadêmico deve ter 1 dígito.',
            'semester.required' => 'O semestre é obrigatório.',
            'semester.digits' => 'O semestre deve ter 1 dígito.',
            'calendar_year.required' => 'O ano calendário é obrigatório.',
            'calendar_year.digits' => 'O ano calendário deve ter 4 dígitos.',
            'specialties.required' => 'Selecione pelo menos uma especialidade.',
            'specialties.*.exists' => 'Uma ou mais especialidades são inválidas.',
        ];
    }
}
