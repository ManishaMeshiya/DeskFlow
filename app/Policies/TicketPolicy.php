<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TicketPolicy
{
    /**
     * See the ticket list. Everyone in a company can (customers only see their own; see the visibleTo scope).
     */
    public function viewAny(User $user): bool
    {
        return $user->company_id !== null;
    }

    /**
     * See one ticket.
     */
    public function view(User $user, Ticket $ticket): Response
    {
        if (! $this->sameCompany($user, $ticket)) {
            return Response::denyAsNotFound();
        }

        if ($user->isStaff() || $ticket->customer_id === $user->id) {
            return Response::allow();
        }

        // A customer looking at someone else's ticket: pretend it doesn't exist
        return Response::denyAsNotFound();
    }

    public function create(User $user): bool
    {
        return $user->company_id !== null;
    }

    /**
     * Change status, priority or details: staff only.
     */
    public function update(User $user, Ticket $ticket): bool
    {
        return $this->sameCompany($user, $ticket) && $user->isStaff();
    }

    /**
     * Assign the ticket to an agent: staff only.
     */
    public function assign(User $user, Ticket $ticket): bool
    {
        return $this->sameCompany($user, $ticket) && $user->isStaff();
    }

    public function delete(User $user, Ticket $ticket): Response
    {
        if (! $this->sameCompany($user, $ticket)) {
            return Response::denyAsNotFound();
        }

        return $user->isOwner()
            ? Response::allow()
            : Response::deny('Only company owners can delete tickets.');
    }

    public function restore(User $user, Ticket $ticket): bool
    {
        return $this->sameCompany($user, $ticket) && $user->isOwner();
    }

    public function forceDelete(User $user, Ticket $ticket): bool
    {
        return $this->sameCompany($user, $ticket) && $user->isOwner();
    }

    /**
     * Defense in depth: the tenant scope should already prevent this,
     * but the policy must never rely on another layer alone.
     */
    private function sameCompany(User $user, Ticket $ticket): bool
    {
        return $user->company_id !== null && $ticket->company_id === $user->company_id;
    }

    public function reply(User $user, Ticket $ticket): Response
    {
        return $this->view($user, $ticket);
    }
}
