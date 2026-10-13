<?php

namespace App\Http\Requests;

use App\Validation\UniversityRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreClinicWaitingListRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'pre_patient_ids' => [
                'required',
                'array',
                'min:1',
            ],
            'pre_patient_ids.*' => [
                'integer',
                UniversityRule::exists('pre_patients', softDeletes: false),
            ],
        ];
    }
}
