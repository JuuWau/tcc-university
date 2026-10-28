<?php

namespace App\Http\Requests;

use App\Validation\UniversityRule;
use Illuminate\Foundation\Http\FormRequest;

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
        ];
    }
}
