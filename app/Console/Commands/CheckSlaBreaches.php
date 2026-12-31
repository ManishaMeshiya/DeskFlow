<?php

namespace App\Console\Commands;

use App\Events\SlaBreached;
use App\Models\Ticket;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;

class CheckSlaBreaches extends Command
{
    protected $signature = 'tickets:check-sla';

    protected $description = 'Flag open tickets without a first response after the SLA window and alert the team';

    public function handle(): int
    {
        $cutoff = now()->subHours((int) config('deskflow.sla_hours'));
        $flagged = 0;

        Ticket::query()
            ->open()                                  // your Day 8 scope: active statuses
            ->whereNull('first_responded_at')
            ->whereNull('sla_breached_at')
            ->where('created_at', '<=', $cutoff)
            ->chunkById(200, function (Collection $tickets) use (&$flagged) {
                foreach ($tickets as $ticket) {
                    // Atomic claim: only one process can flag this ticket
                    $claimed = Ticket::query()
                        ->whereKey($ticket->id)
                        ->whereNull('sla_breached_at')
                        ->update(['sla_breached_at' => now()]);

                    if ($claimed === 0) {
                        continue;
                    }

                    SlaBreached::dispatch($ticket);
                    $flagged++;
                }
            });

        $this->info("Flagged {$flagged} ticket(s) as SLA breached.");

        return self::SUCCESS;
    }
}
