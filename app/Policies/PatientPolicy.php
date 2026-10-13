<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\Role;
use App\Models\User;

class PatientPolicy
{
    public function view(User $user, Patient $patient): bool
    {
        if (! $user->can('patients.personal-page.view')) {
            return false;
        }

        if ($user->hasRole(Role::STUDENT)) {
            return $user->student
                ?->patients()
                ->whereKey($patient->id)
                ->exists() ?? false;
        }

        return true;
    }
}
