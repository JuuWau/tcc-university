<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUniversityThrough;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use BelongsToUniversityThrough, SoftDeletes;

    protected static function universityRelation(): string
    {
        return 'patient';
    }

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_WAITING = 'waiting';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELED = 'canceled';
    public const STATUS_NO_SHOW = 'no_show';
    public const STATUS_RESCHEDULED = 'rescheduled';

    public static function statuses(): array
    {
        return [
            self::STATUS_SCHEDULED,
            self::STATUS_CONFIRMED,
            self::STATUS_WAITING,
            self::STATUS_COMPLETED,
            self::STATUS_CANCELED,
            self::STATUS_NO_SHOW,
            self::STATUS_RESCHEDULED,
        ];
    }

    public static function pendingStatuses(): array
    {
        return [
            self::STATUS_SCHEDULED,
            self::STATUS_CONFIRMED,
            self::STATUS_WAITING,
        ];
    }

    /**
     * Status em que o atendimento ocupa o horário do aluno.
     */
    public static function occupyingStatuses(): array
    {
        return [
            ...self::pendingStatuses(),
            self::STATUS_COMPLETED,
        ];
    }

    protected $fillable = [
        'schedule_enrollment_id',
        'patient_id',
        'student_id',
        'procedure_id',
        'responsible_id',
        'scheduled_start_at',
        'scheduled_end_at',
        'status',
        'notes',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'scheduled_start_at' => 'datetime',
        'scheduled_end_at' => 'datetime',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function enrollment()
    {
        return $this->belongsTo(ScheduleEnrollment::class, 'schedule_enrollment_id');
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function responsible()
    {
        return $this->belongsTo(User::class, 'responsible_id');
    }

    public function procedure()
    {
        return $this->belongsTo(Procedure::class);
    }

    public function slot()
    {
        return $this->hasOneThrough(
            ScheduleSlot::class,
            ScheduleEnrollment::class,
            'id',
            'id',
            'schedule_enrollment_id',
            'schedule_slot_id'
        );
    }
}
