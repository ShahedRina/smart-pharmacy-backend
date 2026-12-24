<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('doses:generate')->daily();
Schedule::command('doses:mark-missed')->everyMinute();
Schedule::command('medications:refill-reminders')->daily();