<?php

namespace App\Listeners;

use App\Events\TicketAssigned;
use App\Jobs\Middleware\SetCurrentCompany;
use App\Notifications\TicketAssignedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendTicketAssignedNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'mail';

    public int $tries = 3;

    /** Don't notify people who assigned the ticket to themselves. */
    public function shouldQueue(TicketAssigned $event): bool
    {
        return $event->ticket->assignee_id !== null
            && $event->ticket->assignee_id !== $event->assignedBy?->id;
    }

    /** @return list<object> */
    public function middleware(TicketAssigned $event): array
    {
        return [new SetCurrentCompany($event->ticket->company_id)];
    }

    public function handle(TicketAssigned $event): void
    {
        $event->ticket->refresh();   // the assignee may have changed again since

        $event->ticket->assignee?->notify(
            new TicketAssignedNotification($event->ticket, $event->assignedBy),
        );
    }
}
