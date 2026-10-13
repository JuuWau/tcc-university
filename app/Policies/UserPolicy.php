<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class UserPolicy
{
    public function view(User $user, User $targetUser): bool
    {
        if (! $user->can('users.personal-page.view')) {
            return false;
        }

        if ($user->hasAnyRole([Role::PROFESSOR, Role::RECEPTIONIST])) {
            return $user->id === $targetUser->id;
        }

        return true;
    }
}
