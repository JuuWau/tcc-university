<?php

namespace App\Http\Requests;

class DashboardStudentsTableRequest extends DashboardRequest
{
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
                'in:name,registration,created_at',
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
