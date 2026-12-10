<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// B10 (Dev B): the cascade, every minute, in this order: free expired holds, close listings
// whose pickup window ended, then open partners-only listings to everyone. Each action also
// checks the clock itself, so a late tick never breaks a rule.
Schedule::command('pegay:expire-holds')->everyMinute()->withoutOverlapping();
Schedule::command('pegay:expire-listings')->everyMinute()->withoutOverlapping();
Schedule::command('pegay:open-to-public')->everyMinute()->withoutOverlapping();

// B9 (Dev B): retry standing pickup auto-claims every minute (after B10, so it sees fresh statuses).
Schedule::command('pegay:auto-claim-standing')->everyMinute()->withoutOverlapping();

// A13 (Dev A): clock-driven notifications. Closing-soon and window-ended alerts every minute,
// and the weekly redirected-meals summary on Monday mornings, Manila time.
Schedule::command('pegay:notify-priority-windows')->everyMinute()->withoutOverlapping();
Schedule::command('pegay:send-weekly-summaries')->weeklyOn(1, '8:00')
    ->timezone(config('pegay.standing_pickups.timezone', 'Asia/Manila'));
