<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('queue:work --stop-when-empty --max-time=50 --timeout=60 --tries=1')->everyMinute()->withoutOverlapping();

Schedule::command('eloasis:send-reminders')->hourly()->timezone('Asia/Jakarta')->withoutOverlapping()->appendOutputTo(storage_path('logs/reminders.log'));

Schedule::command('backup:run --disable-notifications')
    ->dailyAt('02:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/backup.log'));

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
