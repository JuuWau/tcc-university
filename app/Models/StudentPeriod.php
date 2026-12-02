<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class StudentPeriod extends Model
{
    protected $fillable = [
        'student_id',
        'period_id',
        'started_at',
        'ended_at',
        'exit_reason',
        'is_current',
    ];

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->where('is_current', true)->whereNull('ended_at');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function period()
    {
        return $this->belongsTo(Period::class);
    }
}
