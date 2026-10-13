<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

trait BelongsToUniversityThrough
{
    abstract protected static function universityRelation(): string;

    protected static function bootBelongsToUniversityThrough(): void
    {
        static::addGlobalScope('university', function (Builder $builder) {
            if (! Auth::check()) {
                return;
            }

            $builder->whereHas(
                static::universityRelation(),
                fn(Builder $query) => $query->withoutGlobalScope(SoftDeletingScope::class)
            );
        });
    }
}
