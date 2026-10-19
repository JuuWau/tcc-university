<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUniversity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClinicalEvaluation extends Model
{
    use BelongsToUniversity, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'university_id',
        'patient_id',
        'user_id',
        'status',
        'complaint',
        'history',
        'medications',
        'allergies',
        'notes',
        'evaluated_at',
        'completed_at',
    ];

    protected $casts = [
        'evaluated_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ClinicalEvaluationItem::class);
    }

    public function canBeManagedBy(User $user): bool
    {
        if ($user->hasRole(Role::ADMIN)) {
            return true;
        }

        return $user->hasRole(Role::STUDENT)
            && (int) $this->user_id === (int) $user->id
            && $this->status === self::STATUS_DRAFT;
    }
}
