<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUniversity;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Period extends Model
{
    use BelongsToUniversity, SoftDeletes;

    protected $fillable = [
        'university_id',
        'calendar_year',
        'academic_year',
        'semester',
        'active',
    ];

    protected $appends = ['label'];

    protected function label(): Attribute
    {
        return Attribute::get(
            fn () => "{$this->academic_year}º ano {$this->semester}º semestre de {$this->calendar_year}",
        );
    }

    public function university()
    {
        return $this->belongsTo(University::class);
    }

    public function students()
    {
        return $this->belongsToMany(
            Student::class,
            'student_periods'
        )->withPivot(['started_at', 'ended_at', 'is_current']);
    }

    public function studentPeriods()
    {
        return $this->hasMany(StudentPeriod::class);
    }

    public function specialties()
    {
        return $this->belongsToMany(
            Specialty::class,
            'period_specialty'
        )->withTimestamps();
    }   

    public function scheduleSlots()
    {
        return $this->hasMany(ScheduleSlot::class);
    }
}
