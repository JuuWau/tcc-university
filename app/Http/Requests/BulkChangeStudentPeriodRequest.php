<?php

namespace App\Http\Requests;

use App\Constants\StudentPeriodExitReasons;
use App\Validation\UniversityRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkChangeStudentPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['required', 'integer', 'distinct'],
            'period' => ['required', 'integer', UniversityRule::exists('periods')],
            'period_change_reason' => ['nullable', 'string', Rule::in(array_keys(StudentPeriodExitReasons::LABELS))],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'period_change_reason.in' => 'Selecione um motivo válido para a mudança de período.',
        ];
    }
}
