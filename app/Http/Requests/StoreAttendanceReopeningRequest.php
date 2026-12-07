<?php

namespace App\Http\Requests;

use App\Models\AttendanceReopening;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceReopeningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('requestAttendanceReopening', $this->route('slot'));
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'reason' => ['required', Rule::in(array_keys(AttendanceReopening::REASONS))],
            'details' => ['nullable', 'required_if:reason,other', 'string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Selecione o motivo da reabertura.',
            'details.required_if' => 'Descreva o motivo ao selecionar Outro.',
            'details.max' => 'A justificativa deve conter até 1000 caracteres.',
        ];
    }
}
