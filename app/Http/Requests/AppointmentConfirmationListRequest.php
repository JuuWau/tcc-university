<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AppointmentConfirmationListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'clinic_id' => ['nullable', 'integer', 'exists:clinics,id'],
            'period_id' => ['nullable', 'integer', 'exists:periods,id'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', 'in:scheduled,confirmed'],
        ];
    }
}
