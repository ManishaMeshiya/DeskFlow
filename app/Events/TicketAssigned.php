<?php

namespace App\Events;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A ticket was given to an agent. Dispatched by the code that assigns it
 * (claim, assign to me), not by the model, so imports, seeders and bulk
 * updates don't send emails by accident.
 *
 * The assignee is read from $ticket->assignee. Only the person who did the
 * assigning is passed, because the ticket doesn't store it and a queued
 * listener has no logged-in user. Null means the system assigned it.
 */
class TicketAssigned implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Ticket $ticket,
        public ?User $assignedBy = null,
    ) {}
}
