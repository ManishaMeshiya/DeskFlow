<?php

namespace App\Jobs;

use App\Enums\UserRole;
use App\Jobs\Middleware\SetCurrentCompany;
use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\DailySummaryNotification;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Throwable;

class SendDailySummary implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public function __construct(public int $companyId, public string $date)
    {
        $this->onQueue('mail');
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new SetCurrentCompany($this->companyId)];
    }

    public function handle(): void
    {
        // Idempotency key: never send the same company the same day twice
        $key = "daily-summary:{$this->companyId}:{$this->date}";

        if (! Cache::add($key, true, now()->addDays(2))) {
            return;
        }

        try {
            $this->send();
        } catch (Throwable $e) {
            Cache::forget($key);   // let the retry try again
            throw $e;
        }
    }

    private function send(): void
    {
        $company = Company::query()->findOrFail($this->companyId);

        $timezone = (string) config('deskflow.report_timezone');
        $start = CarbonImmutable::parse($this->date, $timezone)->startOfDay()->utc();
        $end = $start->addDay();

        // Half-open window [start, end): a timestamp at exactly midnight belongs to the next day only
        $during = fn (string $column) => Ticket::query()
            ->where($column, '>=', $start)
            ->where($column, '<', $end);

        $responded = $during('first_responded_at')->get(['created_at', 'first_responded_at']);

        $stats = [
            'created' => $during('created_at')->count(),
            'resolved' => $during('resolved_at')->count(),
            'breached' => $during('sla_breached_at')->count(),
            'open_now' => Ticket::query()->open()->count(),
            'avg_first_response_minutes' => $responded->isEmpty()
                ? null
                : (int) round($responded->avg(
                    fn (Ticket $t) => $t->created_at->diffInMinutes($t->first_responded_at),
                )),
        ];

        $owners = User::query()
            ->where('company_id', $this->companyId)
            ->where('role', UserRole::Owner)
            ->get();

        Notification::send($owners, new DailySummaryNotification($company, $this->date, $stats));
    }
}
