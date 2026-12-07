<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUniversity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceReopening extends Model
{
    use BelongsToUniversity;

    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const EXPIRED = 'expired';

    public const REASONS = [
        'missing_attendance' => 'Chamada não registrada',
        'attendance_correction' => 'Correção de presença',
        'technical_issue' => 'Problema técnico',
        'other' => 'Outro',
    ];

    protected $fillable = ['university_id', 'requested_by', 'reason', 'details'];

    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime', 'reviewed_at' => 'immutable_datetime'];
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(ScheduleSlot::class, 'schedule_slot_id')->withTrashed();
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by')->withTrashed();
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withTrashed();
    }

    public function scopeActiveFor(Builder $query, User $user): Builder
    {
        return $query->where('requested_by', $user->id)
            ->where('status', self::APPROVED)
            ->where('expires_at', '>', now());
    }

    public function displayStatus(): string
    {
        if ($this->status === self::APPROVED && $this->expires_at?->lte(now())) {
            return self::EXPIRED;
        }

        return $this->status;
    }
}
