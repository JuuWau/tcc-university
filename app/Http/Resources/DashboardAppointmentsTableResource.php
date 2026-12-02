<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DashboardAppointmentsTableResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'patient' => $this->patient->name . ' (' . $this->patient?->code . ')',
            'student' => $this->student->person->name . ' (' . $this->student->registration . ')',
            'clinic' => $this->slot?->clinic?->name,
            'scheduled_start_at' => $this->scheduled_start_at?->toIso8601String(),
            'status' => $this->status,
        ];
    }
}