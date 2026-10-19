<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class ClinicalEvaluationFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $payload = [];

        foreach (['complaint', 'history', 'medications', 'allergies', 'notes'] as $field) {
            if ($this->input($field) === '') {
                $payload[$field] = null;
            }
        }

        $items = collect($this->input('items', []))
            ->map(function ($item) {
                if (! is_array($item)) {
                    return $item;
                }

                if (($item['tooth'] ?? null) === '') {
                    $item['tooth'] = null;
                }

                if (($item['note'] ?? null) === '') {
                    $item['note'] = null;
                }

                return $item;
            })
            ->all();

        $payload['items'] = $items;

        $this->merge($payload);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function evaluationRules(bool $completing): array
    {
        $universityId = $this->user()?->university_id;

        return [
            'complaint' => [$completing ? 'required' : 'nullable', 'string', 'max:2000'],
            'history' => ['nullable', 'string', 'max:5000'],
            'medications' => ['nullable', 'string', 'max:2000'],
            'allergies' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'items' => ['present', 'array'],
            'items.*.procedure_id' => [
                'required',
                'integer',
                Rule::exists('procedures', 'id')->where(
                    fn ($query) => $query
                        ->where('university_id', $universityId)
                        ->whereNull('deleted_at')
                ),
            ],
            'items.*.tooth' => ['nullable', 'string', 'regex:/^(1[1-8]|2[1-8]|3[1-8]|4[1-8])$/'],
            'items.*.note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $seen = [];

            foreach ($this->input('items', []) as $index => $item) {
                if (! is_array($item)) {
                    continue;
                }

                $key = ($item['tooth'] ?? '').'|'.($item['procedure_id'] ?? '');

                if (isset($seen[$key])) {
                    $validator->errors()->add(
                        "items.$index.procedure_id",
                        'Esse procedimento já está marcado nesse dente.'
                    );
                }

                $seen[$key] = true;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'complaint.required' => 'A queixa principal é obrigatória para concluir a avaliação.',
            'complaint.max' => 'A queixa principal não pode ter mais de 2000 caracteres.',
            'history.max' => 'A história não pode ter mais de 5000 caracteres.',
            'medications.max' => 'Os medicamentos não podem ter mais de 2000 caracteres.',
            'allergies.max' => 'As alergias não podem ter mais de 2000 caracteres.',
            'notes.max' => 'As observações não podem ter mais de 5000 caracteres.',
            'items.present' => 'Informe a lista de procedimentos.',
            'items.array' => 'A lista de procedimentos é inválida.',
            'items.*.procedure_id.required' => 'O procedimento é obrigatório.',
            'items.*.procedure_id.exists' => 'Procedimento selecionado é inválido.',
            'items.*.tooth.regex' => 'Selecione um dente permanente válido.',
            'items.*.note.max' => 'A observação do procedimento não pode ter mais de 500 caracteres.',
        ];
    }
}
