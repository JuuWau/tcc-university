<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminDashboardResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'summary' => $this->resource['summary'],
            'comparison' => $this->resource['comparison'],
            'appointments_evolution' => $this->resource['appointments_evolution'],
            'new_students_evolution' => $this->resource['new_students_evolution'],
            'new_patients_evolution' => $this->resource['new_patients_evolution'],
            'appointments_by_status' => $this->resource['appointments_by_status'],
            'appointments_by_clinic' => $this->resource['appointments_by_clinic'],
        ];
    }
}
