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
            return $slot->date->lte(today()) && $this->isResponsible($user, $slot);
        }

        return false;
    }

    public function updateAttendance(User $user, ScheduleSlot $slot): bool
    {
        if (! $this->viewAttendance($user, $slot)) {
            return false;
        }

        if ($user->hasRole(Role::ADMIN) || $slot->date->isToday()) {
            return true;
        }

        return $slot->date->lt(today()) && $slot->attendanceReopenings()->activeFor($user)->exists();
    }

    public function requestAttendanceReopening(User $user, ScheduleSlot $slot): bool
    {
        return $user->hasRole(Role::PROFESSOR)
            && ! $user->hasRole(Role::ADMIN)
            && $slot->date->lt(today())
            && $this->viewAttendance($user, $slot);
    }

    private function isResponsible(User $user, ScheduleSlot $slot): bool
    {
        return $slot->responsibles()
            ->where('users.id', $user->id)
            ->exists();
    }
}
