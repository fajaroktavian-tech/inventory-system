<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('violations:sync-attendance')
    ->weekdays()
    ->timezone('Asia/Jakarta')
    ->at('16:00')
    ->withoutOverlapping();