<?php

namespace App\Validation;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Unique;

class UniversityRule
{
    public static function exists(string $table, bool $softDeletes = true): Exists
    {
        $universityId = Auth::user()?->university_id;

        return Rule::exists($table, 'id')->where(function (Builder $query) use ($table, $universityId, $softDeletes) {
            $query->where("{$table}.university_id", $universityId);

            if ($softDeletes) {
                $query->whereNull("{$table}.deleted_at");
            }
        });
    }

    public static function unique(string $table, string $column): Unique
    {
        return Rule::unique($table, $column)->where("{$table}.university_id", Auth::user()?->university_id);
    }

    public static function enrollment(): Exists
    {
        $universityId = Auth::user()?->university_id;

        return Rule::exists('schedule_enrollments', 'id')->where(fn(Builder $query) => $query
            ->whereNull('schedule_enrollments.deleted_at')
            ->whereExists(
                fn(Builder $slots) => $slots
                    ->from('schedule_slots')
                    ->whereColumn('schedule_slots.id', 'schedule_enrollments.schedule_slot_id')
                    ->where('schedule_slots.university_id', $universityId)
                    ->whereNull('schedule_slots.deleted_at')
            ));
    }

    public static function responsible(): Exists
    {
        return self::exists('users')->where(fn(Builder $query) => $query->whereExists(
            fn(Builder $roles) => $roles
                ->from('model_has_roles')
                ->whereColumn('model_has_roles.model_id', 'users.id')
                ->where('model_has_roles.model_type', User::class)
                ->whereIn('model_has_roles.role_id', [Role::ADMIN, Role::PROFESSOR])
        ));
    }
}
