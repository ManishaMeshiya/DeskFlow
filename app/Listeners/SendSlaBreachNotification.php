<?php

namespace App\Listeners;

use App\Enums\UserRole;
use App\Events\SlaBreached;
use App\Jobs\Middleware\SetCurrentCompany;
use App\Models\User;
use App\Notifications\SlaBreachedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Notification;

class SendSlaBreachNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'mail';

    public int $tries = 3;

    /** @return list<object> */
    public function middleware(SlaBreached $event): array
    {
        return [new SetCurrentCompany($event->ticket->company_id)];
    }

    public function handle(SlaBreached $event): void
    {
        $ticket = $event->ticket->refresh();

        // Answered in the meantime? Nothing to report.
        if ($ticket->first_responded_at !== null) {
            return;
        }

        // The assigned agent if there is one, otherwise every owner
        $recipients = $ticket->assignee
            ? collect([$ticket->assignee])
            : User::query()
                ->where('company_id', $ticket->company_id)
                ->where('role', UserRole::Owner)
                ->get();

        Notification::send($recipients, new SlaBreachedNotification($ticket));
    }
}
