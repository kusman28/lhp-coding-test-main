<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Send event reminders every hour so the 3-day and 24-hour windows
// are checked frequently enough to catch events in each rolling window.
Schedule::command('events:send-reminders')->hourly();
