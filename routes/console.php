<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tickets:close-resolved')->daily()->timezone(config('app.timezone'));
Schedule::command('tickets:retry-notifications')->hourly()->timezone(config('app.timezone'));
Schedule::command('backup:database')->dailyAt('01:00')->timezone(config('app.timezone'));
