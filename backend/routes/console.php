<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule reminder notifications every hour
Schedule::command('reminders:send')->hourly();

// Clean up old activity logs monthly
Schedule::command('activity:cleanup --days=90')->monthly();
