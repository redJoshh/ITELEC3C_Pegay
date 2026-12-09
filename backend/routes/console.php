<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// B9 (Dev B): retry standing pickup auto-claims every minute.
Schedule::command('pegay:auto-claim-standing')->everyMinute()->withoutOverlapping();
