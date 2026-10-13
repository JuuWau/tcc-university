<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function view(User $user, Student $student): bool
    {
        if ($user->hasAnyRole([Role::ADMIN, Role::RECEPTIONIST, Role::PROFESSOR])) {
            return true;
        }

        if ($user->hasRole(Role::STUDENT)) {
            return $user->student?->id === $student->id;
        }

        return $user->can('students.personal-page.viewPersonalData');
    }

    public function update(User $user, Student $student): bool
    {
        if ($user->hasRole(Role::ADMIN)) {
            return true;
        }

        if ($user->hasRole(Role::STUDENT)) {
            return $user->student?->id === $student->id;
        }

        return $user->can('students.personal-page.updatePersonalData');
    }
}
