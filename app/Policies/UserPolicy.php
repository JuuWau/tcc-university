<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class UserPolicy
{
    public function view(User $user, User $targetUser): bool
    {
        if ((int) $user->university_id !== (int) $targetUser->university_id) {
            return false;
        }

        if (! $user->can('users.personal-page.view')) {
            return false;
        }

        if ($user->hasAnyRole([Role::PROFESSOR, Role::RECEPTIONIST])) {
            return $user->id === $targetUser->id;
        }

        return true;
    }

    public function update(User $user, User $targetUser): bool
    {
        if ((int) $user->university_id !== (int) $targetUser->university_id) {
            return false;
        }

        if ($user->hasRole(Role::ADMIN)) {
            return true;
        }

        return $user->id === $targetUser->id;
    }
}
