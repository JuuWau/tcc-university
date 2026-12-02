<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardRequest extends FormRequest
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
            'period' => [
                'required',
                Rule::in([
                    'day',
                    'week',
                    'month',
                    'year',
                    'all',
                    'custom',
                ]),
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
