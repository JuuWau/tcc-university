<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUniversityThrough;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClinicalEvaluationItem extends Model
{
    use BelongsToUniversityThrough, SoftDeletes;

    protected static function universityRelation(): string
    {
        return 'evaluation';
    }

    protected $fillable = [
        'clinical_evaluation_id',
        'procedure_id',
        'tooth',
        'note',
    ];

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(ClinicalEvaluation::class, 'clinical_evaluation_id');
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(Procedure::class);
    }
}
