<?php

namespace App\Http\Requests;

use App\Validation\UniversityRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePatientStudentDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:20'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', UniversityRule::exists('students')],
            'status' => ['required', 'string', 'in:ativo,inativo,tratamento,pausa_tratamento,abandono,concluido,transferencia'],
        ];
    }
}
