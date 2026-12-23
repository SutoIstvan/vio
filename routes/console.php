<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Prunable models, e.g. 404 log entries nobody has requested for 90 days.
Schedule::command('model:prune')->daily();

// Nova Poshta: the directory of cities and branches at night, parcels on their way all day.
Schedule::command('np:sync-directory')->dailyAt('03:30')->withoutOverlapping();
Schedule::command('np:track')->everyThirtyMinutes()->between('7:00', '23:00')->withoutOverlapping();
