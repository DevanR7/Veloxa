<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

// Generate scheduled presence sessions every day at midnight (00:00)
Schedule::command('presence:generate-sessions')->daily();

// Check for and auto-close sessions every 5 minutes
Schedule::command('presence:close-sessions')->everyFiveMinutes();

// Generate daily dashboard snapshots at 1 AM
Schedule::command('dashboard:snapshot')->dailyAt('01:00');
Schedule::command('contracts:check-expirations')->dailyAt('00:00');
Schedule::command('app:sync-contract-statuses')->dailyAt('00:00');

// Database and Application Backup (Spatie)
Schedule::command('backup:clean')->dailyAt('01:30');
Schedule::command('backup:run')->dailyAt('02:00');

