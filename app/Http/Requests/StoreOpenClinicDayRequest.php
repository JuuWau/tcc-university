<?php

namespace App\Http\Requests;

use App\Validation\UniversityRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreOpenClinicDayRequest extends FormRequest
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
            'period_id' => ['required', 'integer', UniversityRule::exists('periods')],
            'responsible_ids' => ['array'],
            'responsible_ids.*' => ['integer', UniversityRule::responsible()],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'available_slots' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'allow_student_enrollment' => ['required', 'boolean'],
            'allow_student_booking' => ['required', 'boolean'],
            'allow_procedure_booking' => ['required', 'boolean'],
        ];
    }
}
