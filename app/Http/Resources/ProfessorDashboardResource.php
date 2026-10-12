<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProfessorDashboardResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'summary' => $this->resource['summary'],
            'can_open_attendance' => $this->resource['can_open_attendance'],
            'today_sessions' => $this->resource['today_sessions'],
            'upcoming_sessions' => $this->resource['upcoming_sessions'],
        ];
    }
}
