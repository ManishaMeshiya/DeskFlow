<?php

namespace App\Actions\Tickets;

use App\Events\TicketAssigned;
use App\Models\Ticket;
use App\Models\User;
use App\Support\CompanyStats;
use Illuminate\Support\Facades\Cache;

class ClaimTicket
{
    /**
     * Returns null on success, or the name of whoever already has the ticket.
     */
    public function handle(Ticket $ticket, User $agent): ?string
    {
        $lock = Cache::lock("ticket:{$ticket->id}:claim", 10);

        if (! $lock->get()) {
            return 'another agent';   // someone is claiming it at this exact moment
        }

        try {
            $ticket->refresh();   // read the CURRENT state, after we hold the lock

            if ($ticket->assignee_id !== null) {
                return $ticket->assignee->name ?? 'another agent';
            }

            $ticket->assignee_id = $agent->id;
            $ticket->save();   // the observer records "assigned the ticket"

            TicketAssigned::dispatch($ticket->refresh(), $agent);
            CompanyStats::forget($ticket->company_id);

            return null;
        } finally {
            $lock->release();
        }
    }
}
