<?php

use App\Actions\Appointments\MarkPastScheduledAppointmentsAsNoShowAction;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('appointments:mark-no-shows', function (MarkPastScheduledAppointmentsAsNoShowAction $action) {
    $total = $action->execute();

    $this->info("A rotina registrou {$total} falta(s).");
})->purpose('Registra faltas em agendamentos pendentes que já passaram');

Schedule::command('appointments:mark-no-shows')->dailyAt('00:00');
