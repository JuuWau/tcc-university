<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAttendanceRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('updateAttendance', $this->route('slot'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'revision' => ['required', 'string', 'regex:/\A[0-9a-f]{64}\z/'],
            'students' => ['required', 'array'],
            'students.*.id' => ['required', 'distinct', 'integer'],
            'students.*.attended' => ['nullable', 'boolean'],
        ];
    }
}
