<?php

namespace App\Http\Requests;

use App\Validation\UniversityRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PrePatientConvertRequest extends FormRequest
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
        $archivedPatientId = $this->route('prePatient')->patients()->onlyTrashed()->latest('id')->value('id');

        return [
            'code' => [
                'required',
                'string',
                'max:20',
                UniversityRule::unique('patients', 'code')->ignore($archivedPatientId),
            ],
        ];
    }
}
