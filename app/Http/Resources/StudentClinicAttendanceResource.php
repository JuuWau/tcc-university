<?php

namespace App\Http\Resources;

use App\Constants\StudentPeriodExitReasons;
use App\Models\Period;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentClinicAttendanceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $period = new Period([
            'academic_year' => $this->academic_year,
            'semester' => $this->semester,
            'calendar_year' => $this->calendar_year,
        ]);
        $openDays = (int) $this->open_days;
        $enrolledDays = (int) $this->enrolled_days;
        $attendedDays = (int) $this->attended_days;
        $missedDays = (int) $this->missed_days;
        $recordedDays = $attendedDays + $missedDays;

        return [
            'clinic' => ['id' => (int) $this->clinic_id, 'name' => $this->clinic_name],
            'period' => [
                'id' => (int) $this->period_id,
                'name' => $period->label,
                'ended_on' => $this->period_ended_on,
                'exit_reason' => $this->period_exit_reason,
                'exit_reason_label' => StudentPeriodExitReasons::LABELS[$this->period_exit_reason] ?? null,
            ],
            'is_current_period' => (bool) $this->is_current_period,
            'open_days' => $openDays,
            'enrolled_days' => $enrolledDays,
            'canceled_days_by_period_change' => (int) $this->canceled_days_by_period_change,
            'attended_days' => $attendedDays,
            'missed_days' => $missedDays,
            'attendance_percentage' => $recordedDays > 0 ? round($attendedDays * 100 / $recordedDays, 1) : null,
            'fully_enrolled' => $enrolledDays === $openDays,
        ];
    }
}
