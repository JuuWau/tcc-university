<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentDashboardAppointmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient' => $this->patient?->name,
            'patient_id' => $this->patient_id,
            'clinic' => $this->slot?->clinic?->name,
            'specialty' => $this->slot?->clinic?->specialties
                ?->pluck('name')
                ->filter()
                ->unique()
                ->values()
                ->implode(', ') ?: null,
            'scheduled_start_at' => $this->scheduled_start_at?->toIso8601String(),
            'status' => $this->status,
            'can_view_patient' => (bool) $this->can_view_patient,
        ];
    }
}
