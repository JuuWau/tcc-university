<?php

namespace App\Actions\Appointments;

use App\Models\Appointment;

class MarkPastScheduledAppointmentsAsNoShowAction
{
    public function execute(): int
    {
        return Appointment::query()
            ->whereIn('status', Appointment::pendingStatuses())
            ->where('scheduled_end_at', '<', now())
            ->update([
                'status' => Appointment::STATUS_NO_SHOW,
            ]); 
    }
}
