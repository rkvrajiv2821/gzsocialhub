<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Driven by one cPanel cron entry: * * * * * php artisan schedule:run
// call() runs in the same PHP process, because shared hosts often disable proc_open.
Schedule::call(fn () => Artisan::call('social:publish-due'))
    ->name('social:publish-due')->everyMinute()->withoutOverlapping(10);
Schedule::call(fn () => Artisan::call('social:refresh-tokens'))
    ->name('social:refresh-tokens')->dailyAt('02:30');
