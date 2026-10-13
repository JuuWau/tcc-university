<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUniversity;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Specialty extends Model
{
    use BelongsToUniversity, SoftDeletes;

    protected $fillable = [
        'name',
        'university_id',
    ];

    public function periods()
    {
        return $this->belongsToMany(
            Period::class,
            'period_specialty'
        )->withTimestamps();
    }

    public function procedures()
    {
        return $this->hasMany(Procedure::class);
    }

    public function clinics(): BelongsToMany
    {
        return $this->belongsToMany(Clinic::class, 'clinic_specialty');
    }
}
