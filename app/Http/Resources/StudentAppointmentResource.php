<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentAppointmentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $scheduleSlot = $this->enrollment?->slot;

        return [
            'id' => $this->id,
            'date' => $this->scheduled_start_at?->format('d/m/Y'),
            'start_time' => $this->scheduled_start_at?->format('H:i'),
            'end_time' => $this->scheduled_end_at?->format('H:i'),
            'status' => $this->status,
            'clinic' => $scheduleSlot?->clinic
                ? [
                    'id' => $scheduleSlot->clinic->id,
                    'name' => $scheduleSlot->clinic->name,
                ]
                : null,
            'period' => $scheduleSlot?->period
                ? [
                    'id' => $scheduleSlot->period->id,
                    'name' => $scheduleSlot->period->label,
                ]
                : null,
            'patient' => $this->patient
                ? [
                    'id' => $this->patient->id,
                    'name' => $this->patient->name,
                ]
                : null,
            'procedure' => $this->procedure
                ? [
                    'id' => $this->procedure->id,
                    'name' => $this->procedure->name,
                ]
                : null,
            'responsibles' => $scheduleSlot?->responsibles
                ?->map(fn ($responsible) => [
                    'id' => $responsible->id,
                    'name' => $responsible->person?->name,
                ])
                ->values()
                ->all() ?? [],
        ];
    }
}
