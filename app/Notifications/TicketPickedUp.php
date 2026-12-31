<?php

namespace App\Notifications;

use App\Jobs\Middleware\SetCurrentCompany;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the customer that an agent is now working on their ticket.
 */
class TicketPickedUp extends Notification implements ShouldQueueAfterCommit
{
    use Queueable;

    public function __construct(
        public Ticket $ticket,
        public User $assignee,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /** @return array<string, string> */
    public function viaQueues(): array
    {
        return ['mail' => 'mail', 'database' => 'default'];
    }

    /** @return list<object> */
    public function middleware(object $notifiable, string $channel): array
    {
        return [new SetCurrentCompany($this->ticket->company_id)];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("We're working on {$this->ticket->number}")
            ->line("{$this->assignee->name} is now handling your ticket: {$this->ticket->subject}")
            ->action('View ticket', route('tickets.show', $this->ticket));
    }

    /**
     * @return array{ticket_id: int, ticket_number: string, message: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->number,
            'message' => "{$this->assignee->name} is now handling {$this->ticket->number}",
            'url' => route('tickets.show', $this->ticket, absolute: false),
        ];
    }
}
