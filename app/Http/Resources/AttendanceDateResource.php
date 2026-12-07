<?php

namespace App\Http\Resources;

use App\Models\Role;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceDateResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray($request): array
    {
        $start = substr($this->start_time, 0, 5);
        $end = substr($this->end_time, 0, 5);

        return [
            'id' => $this->id,
            'date' => $this->date,
            'label' => $this->date->format('d/m/Y')." · {$start} às {$end}",
            'editable' => $request->user()->can('attendance.update') && (
                $request->user()->hasRole(Role::ADMIN) || $this->date->isToday() || $this->has_active_reopening
            ),
        ];
    }
}
