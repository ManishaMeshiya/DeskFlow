<?php

namespace App\Support;

use App\Models\Tag;
use App\Models\Ticket;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class CompanyStats
{
    public static function key(int $companyId): string
    {
        return "stats:company:{$companyId}";
    }

    /**
     * Fresh for 1 minute; stale (served instantly, refreshed in the background) up to 10 minutes.
     *
     * @return array<string, mixed>
     */
    public function get(int $companyId): array
    {
        return Cache::flexible(
            self::key($companyId),
            [60, 600],
            fn () => $this->calculate($companyId),
        );
    }

    /** Delete the cached stats, after the current transaction commits (or right away if there is none). */
    public static function forget(int $companyId): void
    {
        DB::afterCommit(fn () => Cache::forget(self::key($companyId)));
    }

    /** @return array<string, mixed> */
    private function calculate(int $companyId): array
    {
        $tickets = fn () => Ticket::query()->where('company_id', $companyId);

        return [
            'open' => $tickets()->open()->count(),
            'unassigned' => $tickets()->open()->whereNull('assignee_id')->count(),
            'avg_first_response_minutes' => $this->averageFirstResponse($companyId),
            'by_category' => $this->byCategory($companyId),
            'per_day' => $this->perDay($companyId),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    private function averageFirstResponse(int $companyId): ?int
    {
        $responded = Ticket::query()
            ->where('company_id', $companyId)
            ->where('created_at', '>=', now()->subDays(30))
            ->whereNotNull('first_responded_at')
            ->get(['created_at', 'first_responded_at']);

        if ($responded->isEmpty()) {
            return null;
        }

        return (int) round($responded->avg(
            fn (Ticket $t) => $t->created_at->diffInMinutes($t->first_responded_at),
        ));
    }

    /** @return list<array{name: string, total: int}> */
    private function byCategory(int $companyId): array
    {
        return Tag::query()
            ->where('company_id', $companyId)
            ->withCount(['tickets' => fn ($q) => $q->open()])
            ->orderByDesc('tickets_count')
            ->limit(8)
            ->get()
            ->map(fn (Tag $tag) => ['name' => $tag->name, 'total' => (int) $tag->tickets_count])
            ->filter(fn (array $row) => $row['total'] > 0)
            ->values()
            ->all();
    }

    /** @return list<array{date: string, total: int}> */
    private function perDay(int $companyId): array
    {
        $from = CarbonImmutable::today()->subDays(13);

        $counts = Ticket::query()
            ->where('company_id', $companyId)
            ->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        // Fill days with no tickets with 0, so the chart has no gaps
        return collect(range(0, 13))
            ->map(function (int $offset) use ($from, $counts) {
                $day = $from->addDays($offset)->toDateString();

                return ['date' => $day, 'total' => (int) ($counts[$day] ?? 0)];
            })
            ->all();
    }
}
