<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Automated ISP Monthly Expiration and Cutoff Scheduler
// Runs every hour and checks for accounts that exceeded their monthly limit
Schedule::command('isp:check-expirations')
    ->hourly()
    ->runInBackground();

// Generate monthly invoices and SMS notifications on the 1st of every month
Schedule::command('isp:generate-invoices --notify')
    ->monthlyOn(1, '06:00')
    ->runInBackground();

// Sync live MikroTik PPPoE online/offline status
Schedule::command('isp:sync-online-status')
    ->everyMinute()
    ->runInBackground();
