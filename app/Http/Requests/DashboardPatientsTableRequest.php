<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class DashboardPatientsTableRequest extends FormRequest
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
            'page' => [
                'sometimes',
                'integer',
                'min:1',
            ],
            'per_page' => [
                'sometimes',
                'integer',
                'min:5',
                'max:100',
            ],
            'sort_field' => [
                'sometimes',
                'string',
                'in:name,patient_type,created_at',
            ],
            'sort_dir' => [
                'sometimes',
                'string',
                'in:asc,desc',
            ],
            'period' => [
                'required',
                'in:day,week,month,year,custom',
            ],
            'start_date' => [
                'nullable',
                'date',
                'required_if:period,custom',
            ],
            'end_date' => [
                'nullable',
                'date',
                'required_if:period,custom',
                'after_or_equal:start_date',
            ],
        ];
    }
}
