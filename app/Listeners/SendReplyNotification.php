<?php

namespace App\Listeners;

use App\Events\ReplyPosted;
use App\Jobs\Middleware\SetCurrentCompany;
use App\Notifications\NewReplyNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendReplyNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'mail';

    public int $tries = 3;

    /** Internal notes are for staff only: never notify the customer. */
    public function shouldQueue(ReplyPosted $event): bool
    {
        return ! $event->reply->is_internal;
    }

    /** @return list<object> */
    public function middleware(ReplyPosted $event): array
    {
        return [new SetCurrentCompany($event->reply->company_id)];
    }

    public function handle(ReplyPosted $event): void
    {
        $reply = $event->reply;
        $ticket = $reply->ticket;

        $recipient = $reply->user_id === $ticket->customer_id
            ? $ticket->assignee    // the customer replied → tell the assigned agent
            : $ticket->customer;   // staff replied → tell the customer

        $recipient?->notify(new NewReplyNotification($reply));
    }
}
