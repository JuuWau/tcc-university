<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

class StudentDashboardPatientResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'clinic' => $this->clinic,
            'specialty' => $this->specialty,
            'appointments_count' => (int) $this->appointments_count,
            'last_appointment_at' => $this->last_appointment_at
                ? $this->asIso8601($this->last_appointment_at)
                : null,
            'next_appointment_at' => $this->next_appointment_at
                ? $this->asIso8601($this->next_appointment_at)
                : null,
            'can_view' => (bool) $this->can_view_patient,
        ];
    }

    private function asIso8601(mixed $value): string
    {
        return Carbon::parse($value)
            ->timezone((string) config('app.timezone'))
            ->toIso8601String();
    }
}
