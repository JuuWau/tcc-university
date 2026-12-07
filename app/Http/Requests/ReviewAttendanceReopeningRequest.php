<?php

namespace App\Http\Requests;

use App\Models\AttendanceReopening;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewAttendanceReopeningRequest extends FormRequest
{
    public function authorize(): Response
    {
        $reopening = $this->route('reopening');

        return (int) $reopening->university_id === (int) $this->user()?->university_id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([AttendanceReopening::APPROVED, AttendanceReopening::REJECTED])],
        ];
    }
}
