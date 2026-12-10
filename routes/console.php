<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function ($command) {
    $command->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

if (config('content.site_id')) {
    Schedule::command('content:sync --since=auto')
        ->everyFifteenMinutes()
        ->withoutOverlapping();

    Schedule::command('content:sync --only=promos')
        ->dailyAt('00:05')
        ->withoutOverlapping();
}
