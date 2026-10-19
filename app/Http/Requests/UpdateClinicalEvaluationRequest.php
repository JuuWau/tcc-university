<?php

namespace App\Http\Requests;

use App\Models\ClinicalEvaluation;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateClinicalEvaluationRequest extends ClinicalEvaluationFormRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'complete' => $this->boolean('complete'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $evaluation = $this->route('evaluation');

        $requiresComplaint = $this->boolean('complete')
            || ($evaluation instanceof ClinicalEvaluation
                && $evaluation->status === ClinicalEvaluation::STATUS_COMPLETED);

        return [
            ...$this->evaluationRules($requiresComplaint),
            'complete' => ['sometimes', 'boolean'],
        ];
    }
}
