<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReceptionistDashboardAppointmentResource extends JsonResource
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
            'patient' => $this->patient?->name,
            'student' => $this->student?->person?->name,
            'clinic' => $this->slot?->clinic?->name,
            'period' => $this->slot?->period
                ? "{$this->slot->period->academic_year}º ano - {$this->slot->period->semester}º semestre de {$this->slot->period->calendar_year}"
                : null,
            'scheduled_start_at' => $this->scheduled_start_at?->toIso8601String(),
            'status' => $this->status,
        ];
    }

}
