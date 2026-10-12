<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReceptionistDashboardStudentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student' => $this->student?->person?->name,
            'clinic' => $this->slot?->clinic?->name,
            'period' => $this->slot?->period
                ? "{$this->slot->period->academic_year}º ano - {$this->slot->period->semester}º semestre de {$this->slot->period->calendar_year}"
                : null,
            'start_time' => $this->slot?->start_time,
            'end_time' => $this->slot?->end_time,
            'status' => $this->status,
            'appointments_count' => $this->appointments_count ?? 0,
        ];
    }
}
