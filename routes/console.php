<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('orders:expire-unpaid')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('saas:process-subscriptions')
    ->hourly()
    ->withoutOverlapping();

Schedule::command('ai:run-automations')
    ->hourly()
    ->withoutOverlapping();
