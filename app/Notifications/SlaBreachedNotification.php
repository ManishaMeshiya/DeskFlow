<?php

namespace App\Notifications;

use App\Models\Ticket;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SlaBreachedNotification extends Notification
{
    public function __construct(public Ticket $ticket) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database', 'broadcast'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $hours = config('deskflow.sla_hours');

        return (new MailMessage)
            ->subject("SLA breached: {$this->ticket->number} has no reply after {$hours} hours")
            ->line("Ticket {$this->ticket->number} (\"{$this->ticket->subject}\") has been waiting more than {$hours} hours for a first response.")
            ->action('Open ticket', route('tickets.show', $this->ticket));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'sla_breached',
            'ticket_id' => $this->ticket->id,
            'ticket_number' => $this->ticket->number,
            'subject' => $this->ticket->subject,
            'message' => "{$this->ticket->number} breached its SLA: no reply after ".config('deskflow.sla_hours').' hours.',
        ];
    }
}
