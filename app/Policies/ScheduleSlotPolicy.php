<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\ScheduleSlot;
use App\Models\User;

class ScheduleSlotPolicy
{
    public function viewAttendance(User $user, ScheduleSlot $slot): bool
    {
        if ((int) $slot->university_id !== (int) $user->university_id) {
            return false;
        }

        if ($user->hasRole(Role::ADMIN)) {
            return true;
        }

        if ($user->hasRole(Role::PROFESSOR)) {
            return $this->isResponsible($user, $slot);
        }

        return false;
    }

    public function updateAttendance(User $user, ScheduleSlot $slot): bool
    {
        if ((int) $slot->university_id !== (int) $user->university_id) {
            return false;
        }

        if ($user->hasRole(Role::ADMIN)) {
            return true;
        }

        if ($user->hasRole(Role::PROFESSOR)) {
            return $slot->date->isToday() && $this->isResponsible($user, $slot);
        }

        return false;
    }

    private function isResponsible(User $user, ScheduleSlot $slot): bool
    {
        return $slot->responsibles()
            ->where('users.id', $user->id)
            ->exists();
    }
}
