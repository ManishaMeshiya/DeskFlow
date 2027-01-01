<?php

namespace App\Observers;

use App\Enums\ActivityEvent;
use App\Enums\TicketStatus;
use App\Models\Activity;
use App\Models\Company;
use App\Models\Ticket;
use App\Services\TicketNumberGenerator;
use App\Support\CompanyStats;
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

        [$sequence, $slug] = DB::transaction(function () use ($ticket) {
            $company = Company::query()
                ->whereKey($ticket->company_id)
                ->lockForUpdate()
                ->firstOrFail();

            $company->increment('ticket_sequence');

            return [$company->ticket_sequence, $company->slug];
        });

        $ticket->number = $this->numbers->generate($slug, $sequence);
    }

    /**
     * After the INSERT: log that the ticket was opened.
     */
    public function created(Ticket $ticket): void
    {
        Activity::record($ticket, ActivityEvent::Created, 'opened the ticket');
        CompanyStats::forget($ticket->company_id);
    }

    public function updating(Ticket $ticket): void
    {
        if ($ticket->isDirty('status')) {
            if ($ticket->status === TicketStatus::Resolved) {
                $ticket->resolved_at = now();
            } elseif ($ticket->status->isActive()) {
                $ticket->resolved_at = null;   // reopened
            }
            // moving Resolved → Closed keeps resolved_at
        }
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
        if ($ticket->wasChanged(['status', 'assignee_id', 'priority'])) {
            CompanyStats::forget($ticket->company_id);
        }
    }

    public function deleted(Ticket $ticket): void     // soft delete: add if you don't have it
    {
        CompanyStats::forget($ticket->company_id);
    }

    public function restored(Ticket $ticket): void    // add if you don't have it
    {
        CompanyStats::forget($ticket->company_id);
    }

    /**
     * After a permanent delete: clean up polymorphic children.
     */
    public function forceDeleted(Ticket $ticket): void
    {
        $ticket->activities()->delete();
        $ticket->attachments()->delete();
        CompanyStats::forget($ticket->company_id);
    }
}
