<?php

namespace App\Http\Requests;

use App\Validation\UniversityRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePatientStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'student_id' => ['nullable', 'integer', UniversityRule::exists('students')],
        ];
    }
}
