<?php

namespace App\Http\Resources;

use App\Models\AttendanceReopening;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceReopeningResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->displayStatus(),
            'reason' => AttendanceReopening::REASONS[$this->reason],
            'details' => $this->details,
            'requested_at' => $this->created_at->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'professor' => $this->requester?->person?->name ?? $this->requester?->email,
            'reviewer' => $this->reviewer?->person?->name ?? $this->reviewer?->email,
            'clinic' => $this->slot?->clinic?->name,
            'period' => $this->slot?->period?->label,
            'date' => $this->slot?->date?->format('d/m/Y'),
            'start_time' => substr($this->slot?->start_time ?? '', 0, 5),
            'end_time' => substr($this->slot?->end_time ?? '', 0, 5),
        ];
    }
}
