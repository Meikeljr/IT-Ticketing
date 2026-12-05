<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tickets:close-resolved')->daily();
Schedule::command('tickets:retry-notifications')->hourly();
Schedule::command('tickets:send-sla-reminders')->hourly()->withoutOverlapping();
