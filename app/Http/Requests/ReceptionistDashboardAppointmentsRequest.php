<?php

namespace App\Http\Requests;

use App\Models\Appointment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReceptionistDashboardAppointmentsRequest extends FormRequest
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
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:5', 'max:100'],
            'sort_field' => [
                'sometimes',
                'string',
                'in:patient,student,clinic,scheduled_start_at,status',
            ],
            'sort_dir' => [
                'sometimes',
                'string',
                'in:asc,desc',
            ],
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],
            'status' => [
                'nullable',
                'string',
                Rule::in(Appointment::statuses()),
            ],
            'clinic_id' => [
                'nullable',
                'integer',
                'exists:clinics,id',
            ],
            'period_id' => [
                'nullable',
                'integer',
                'exists:periods,id',
            ],
        ];
    }
}
