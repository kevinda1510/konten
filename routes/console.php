<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('social:sync-metrics')->hourly()->withoutOverlapping();
Schedule::command('social:sync-metrics --check-tokens')->dailyAt('01:00')->withoutOverlapping();
Schedule::command('social:sync-metrics --daily-recap')->dailyAt('23:50')->withoutOverlapping();
