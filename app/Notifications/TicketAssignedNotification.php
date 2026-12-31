<?php

namespace App\Notifications;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TicketAssignedNotification extends Notification
{
    public function __construct(
        public Ticket $ticket,
        public ?User $assignedBy = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database', 'broadcast'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Ticket {$this->ticket->number} was assigned to you")
            ->line($this->message())
            ->line("Subject: {$this->ticket->subject}")
            ->action('Open ticket', route('tickets.show', $this->ticket));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'ticket_assigned',
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->number,
            'subject' => $this->ticket->subject,
            'message' => $this->message(),
        ];
    }

    private function message(): string
    {
        return $this->assignedBy
            ? "{$this->assignedBy->name} assigned you ticket {$this->ticket->number}."
            : "Ticket {$this->ticket->number} was assigned to you.";
    }
}
