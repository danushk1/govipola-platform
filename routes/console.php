<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

/* -------------------------------------------------------------------------- */
/*                         Platform Background Schedulers                     */
/* -------------------------------------------------------------------------- */

// 1. Check & close expired listing bidding deadlines every 5 minutes
Schedule::command('listings:expire-deadlines')
    ->everyFiveMinutes()
    ->runInBackground();

// 2. Clean up expired Boosts, Featured flags, and Urgent badges hourly
Schedule::command('promotions:cleanup')
    ->hourly()
    ->runInBackground();

// 3. Nightly points ledger reconciliation audit at 02:00 AM
Schedule::command('points:reconcile')
    ->dailyAt('02:00')
    ->runInBackground();

// 4. Purge approved/rejected bank receipt PDFs & images after 7 days (1 week retention)
Schedule::command('receipts:purge-old')
    ->dailyAt('02:30')
    ->runInBackground();
