<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUniversity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ScheduleSlot extends Model
{
    use BelongsToUniversity, SoftDeletes;

    protected $fillable = [
        'university_id',
        'period_id',
        'clinic_id',
        'date',
        'start_time',
        'end_time',
        'available_slots',
        'allow_student_booking',
        'allow_student_enrollment',
        'allow_procedure_booking',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'available_slots' => 'integer',
        ];
    }

    public function scopeStartsAfter(Builder $query, CarbonInterface $time): Builder
    {
        $date = $time->toDateString();

        return $query->where(function (Builder $slots) use ($date, $time) {
            $slots->whereDate('schedule_slots.date', '>', $date)
                ->orWhere(fn (Builder $sameDay) => $sameDay
                    ->whereDate('schedule_slots.date', $date)
                    ->whereTime('schedule_slots.start_time', '>', $time->toTimeString()));
        });
    }

    public function university()
    {
        return $this->belongsTo(University::class);
    }

    public function period()
    {
        return $this->belongsTo(Period::class);
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function responsibles()
    {
        return $this->belongsToMany(
            User::class,
            'schedule_slots_responsibles',
            'schedule_slot_id',
            'user_id'
        )->withTimestamps();
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(ScheduleEnrollment::class);
    }

    public function attendanceReopenings(): HasMany
    {
        return $this->hasMany(AttendanceReopening::class);
    }

    public function occupiedEnrollments(): HasMany
    {
        return $this->enrollments()->where('status', '!=', ScheduleEnrollment::STATUS_CANCELED);
    }

    public function remainingSeats(?int $occupiedCount = null): ?int
    {
        if ($this->available_slots <= 0) {
            return null;
        }

        return max(0, $this->available_slots - ($occupiedCount ?? $this->occupiedEnrollments()->count()));
    }
}
