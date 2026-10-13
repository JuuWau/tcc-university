<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use App\Validation\UniversityRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAppointmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'schedule_enrollment_id' => [
                'required',
                'integer',
                UniversityRule::enrollment(),
            ],
            'patient_id' => [
                'required',
                'integer',
                UniversityRule::exists('patients'),
            ],
            'procedure_id' => [
                'nullable',
                'integer',
                UniversityRule::exists('procedures'),
            ],
            'status' => [
                'required',
                Rule::in(Appointment::statuses()),
            ],
            'scheduled_start_at' => [
                'required',
                'date',
                'after_or_equal:today',
            ],
            'scheduled_end_at' => [
                'required',
                'date',
                'after:scheduled_start_at',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }
}
