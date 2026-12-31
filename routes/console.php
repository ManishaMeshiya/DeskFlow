<?php

use App\Console\Commands\AutoCloseResolvedTickets;
use App\Console\Commands\CheckSlaBreaches;
use App\Console\Commands\SendDailySummaries;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

$tz = (string) config('deskflow.report_timezone');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
/*
| Business tasks
*/
Schedule::command(CheckSlaBreaches::class)
    ->hourly()
    ->withoutOverlapping(30)
    ->onOneServer();

Schedule::command(AutoCloseResolvedTickets::class)
    ->dailyAt('04:00')
    ->timezone($tz)
    ->withoutOverlapping(60)
    ->onOneServer();

Schedule::command(SendDailySummaries::class)
    ->dailyAt('08:00')
    ->timezone($tz)
    ->onOneServer();

/*
| Maintenance
*/
Schedule::command('model:prune')->dailyAt('03:00')->timezone($tz)->onOneServer()->runInBackground();
Schedule::command('sanctum:prune-expired --hours=24')->daily()->onOneServer();
Schedule::command('queue:prune-failed --hours=168')->daily()->onOneServer();
Schedule::command('queue:prune-batches --hours=48 --unfinished=72')->daily()->onOneServer();
Schedule::command('horizon:snapshot')->everyFiveMinutes()->onOneServer();
