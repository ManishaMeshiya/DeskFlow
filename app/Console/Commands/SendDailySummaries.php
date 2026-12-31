<?php

namespace App\Console\Commands;

use App\Jobs\SendDailySummary;
use App\Models\Company;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SendDailySummaries extends Command
{
    protected $signature = 'reports:daily-summary {--date= : The day to report on (Y-m-d), defaults to yesterday}';

    protected $description = 'Queue the daily summary email for every active company';

    public function handle(): int
    {
        $timezone = (string) config('deskflow.report_timezone');

        $date = $this->option('date')
            ? CarbonImmutable::parse((string) $this->option('date'), $timezone)
            : CarbonImmutable::yesterday($timezone);

        $count = 0;

        Company::query()->where('is_active', true)->lazyById()->each(function (Company $company) use ($date, &$count) {
            SendDailySummary::dispatch($company->id, $date->toDateString());
            $count++;
        });

        $this->info("Queued daily summaries for {$count} compan(ies) for {$date->toDateString()}.");

        return self::SUCCESS;
    }
}
