<?php

namespace App\Observers;

use App\Models\Reply;
use App\Models\Ticket;
use App\Support\CompanyStats;

class ReplyObserver
{
    /**
     * Handle the Reply "created" event.
     */
    public function created(Reply $reply): void
    {
        $ticket = $reply->ticket;

        // Only a reply from someone other than the customer counts as a response
        if ($reply->user_id === $ticket->customer_id) {
            return;
        }

        // Only set it the first time
        $updated = Ticket::query()
            ->whereKey($ticket->id)
            ->whereNull('first_responded_at')
            ->update(['first_responded_at' => $reply->created_at]);

        if ($updated > 0) {
            CompanyStats::forget($reply->company_id);
        }
    }

    /**
     * Handle the Reply "updated" event.
     */
    public function updated(Reply $reply): void
    {
        //
    }

    /**
     * Handle the Reply "deleted" event.
     */
    public function deleted(Reply $reply): void
    {
        //
    }

    /**
     * Handle the Reply "restored" event.
     */
    public function restored(Reply $reply): void
    {
        //
    }

    /**
     * Handle the Reply "force deleted" event.
     */
    public function forceDeleted(Reply $reply): void
    {
        //
    }
}
