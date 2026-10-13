<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUniversity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
class Clinic extends Model
{
    use BelongsToUniversity, SoftDeletes;

    protected $fillable = [
        'university_id',
        'name',
        'active',
        'specialty_id',
    ];

    protected $casts = [
        'active' => 'boolean',
    ];

    public function scheduleSlots()
    {
        return $this->hasMany(ScheduleSlot::class);
    }

    public function waitingList(): HasMany
    {
        return $this->hasMany(ClinicWaitingList::class);
    }

    public function prePatientClinics(): HasMany
    {
        return $this->hasMany(PrePatientClinic::class);
    }

    public function patients(): BelongsToMany
    {
        return $this->belongsToMany(
            Patient::class,
            'patient_clinics'
        )->withPivot('enrolled_at');
    }

    public function specialties(): BelongsToMany
    {
        return $this->belongsToMany(Specialty::class, 'clinic_specialty')->withTimestamps();;
    }

    public function scheduleEnrollments()
    {
        return $this->hasManyThrough(
            ScheduleEnrollment::class,
            ScheduleSlot::class,
            'clinic_id',
            'schedule_slot_id',
            'id',
            'id'
        );
    }
}
