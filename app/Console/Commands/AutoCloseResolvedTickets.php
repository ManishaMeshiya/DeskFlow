<?php

namespace App\Console\Commands;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class AutoCloseResolvedTickets extends Command
{
    protected $signature = 'tickets:auto-close {--dry-run : Only show how many tickets would be closed}';

    protected $description = 'Close tickets that have been resolved and quiet for the configured number of days';

    public function handle(): int
    {
        $cutoff = now()->subDays((int) config('deskflow.auto_close_days'));

        $query = Ticket::query()
            ->where('status', TicketStatus::Resolved)
            ->where('resolved_at', '<=', $cutoff)
            ->whereDoesntHave('replies', fn (Builder $q) => $q->where('created_at', '>', $cutoff));

        if ($this->option('dry-run')) {
            $this->info("Would close {$query->count()} ticket(s).");

            return self::SUCCESS;
        }

        $closed = 0;

        $query->chunkById(200, function (Collection $tickets) use (&$closed) {
            foreach ($tickets as $ticket) {
                // status isn't fillable, so update([...]) would silently drop it outside production
                $ticket->status = TicketStatus::Closed;
                $ticket->save();   // fires the observer → activity log
                $closed++;
            }
        });

        $this->info("Closed {$closed} ticket(s).");

        return self::SUCCESS;
    }
}
