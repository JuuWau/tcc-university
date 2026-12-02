<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class DashboardPatientsTableRequest extends DashboardRequest
{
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
            ...parent::rules(),
        ];
    }
}
