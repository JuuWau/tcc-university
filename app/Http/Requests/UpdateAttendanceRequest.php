<?php

namespace App\Http\Requests;

use App\Models\ScheduleEnrollment;
use App\Models\ScheduleSlot;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        $slot = $this->route('slot');

        return [
            'students' => ['required', 'array'],
            'students.*.id' => [
                'required',
                'integer',
                Rule::exists('schedule_enrollments', 'id')
                    ->where('schedule_slot_id', $slot instanceof ScheduleSlot ? $slot->id : $slot)
                    ->whereNot('status', ScheduleEnrollment::STATUS_CANCELED)
                    ->whereNull('deleted_at'),
            ],
            'students.*.attended' => [
                'nullable',
                'boolean',
            ],
        ];
    }
}
