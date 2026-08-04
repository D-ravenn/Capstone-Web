<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Time-based operational alerts (missing feed/medicine/env, visitor overstay,
| inventory expiry, harvest age). Domain events still create immediate alerts.
|
| Development: php artisan schedule:work
|              or php artisan riamel:sync-operational-alerts
| Production:  cron every minute → php artisan schedule:run
|              (this job runs every 15 minutes, withoutOverlapping)
*/
Schedule::command('riamel:sync-operational-alerts')
    ->everyFifteenMinutes()
    ->withoutOverlapping(15);
