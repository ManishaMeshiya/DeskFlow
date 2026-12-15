<?php

namespace App\Observers;

use App\Enums\ActivityEvent;
use App\Models\Activity;
use App\Models\Company;
use App\Models\Ticket;
use App\Services\TicketNumberGenerator;
use Illuminate\Support\Facades\DB;

class TicketObserver
{
    public function __construct(
        private TicketNumberGenerator $numbers,
    ) {}

    /**
     * Before the INSERT: give the ticket its number.
     */
    public function creating(Ticket $ticket): void
    {
        if ($ticket->number !== null) {
            return;
        }

        $sequence = DB::transaction(function () use ($ticket) {
            $company = Company::query()
                ->whereKey($ticket->company_id)
                ->lockForUpdate()
                ->firstOrFail();

            $company->increment('ticket_sequence');

            return $company->ticket_sequence;
        });

        $company = Company::find($ticket->company_id);

        $ticket->number = $this->numbers->generate($company->slug, $sequence);
    }

    /**
     * After the INSERT: log that the ticket was opened.
     */
    public function created(Ticket $ticket): void
    {
        Activity::record($ticket, ActivityEvent::Created, 'opened the ticket');
    }

    /**
     * After an UPDATE: log status and assignee changes.
     */
    public function updated(Ticket $ticket): void
    {
        if ($ticket->wasChanged('status')) {
            Activity::record($ticket, ActivityEvent::StatusChanged, 'changed the status', [
                'from' => $ticket->getOriginal('status')->value,
                'to' => $ticket->status->value,
            ]);
        }

        if ($ticket->wasChanged('assignee_id')) {
            Activity::record($ticket, ActivityEvent::Assigned, $ticket->assignee_id
                ? 'assigned the ticket'
                : 'unassigned the ticket');
        }
    }

    /**
     * After a permanent delete: clean up polymorphic children.
     */
    public function forceDeleted(Ticket $ticket): void
    {
        $ticket->activities()->delete();
        $ticket->attachments()->delete();
    }
}
