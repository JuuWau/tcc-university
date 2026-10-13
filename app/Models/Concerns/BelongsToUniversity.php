<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait BelongsToUniversity
{
    protected static function bootBelongsToUniversity(): void
    {
        static::addGlobalScope('university', function (Builder $builder) {
            $universityId = self::authenticatedUniversityId();

            if ($universityId !== null) {
                $builder->where(
                    $builder->getModel()->qualifyColumn('university_id'),
                    $universityId
                );
            }
        });

        static::creating(function (Model $model) {
            if (blank($model->getAttribute('university_id'))) {
                $model->setAttribute('university_id', self::authenticatedUniversityId());
            }
        });
    }

    private static function authenticatedUniversityId(): ?int
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user?->university_id;
    }
}
