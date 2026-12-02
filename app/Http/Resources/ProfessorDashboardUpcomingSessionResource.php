<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfessorDashboardUpcomingSessionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'clinic_id' => $this->clinic_id,
            'period_id' => $this->period_id,
            'date' => $this->date?->format('Y-m-d'),
            'start_time' => $this->start_time
                ? substr((string) $this->start_time, 0, 5)
                : null,
            'end_time' => $this->end_time
                ? substr((string) $this->end_time, 0, 5)
                : null,
            'clinic' => $this->clinic?->name,
            'period' => $this->period?->label,
        ];
    }
}