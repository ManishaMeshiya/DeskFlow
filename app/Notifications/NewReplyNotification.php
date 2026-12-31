<?php

namespace App\Notifications;

use App\Models\Reply;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class NewReplyNotification extends Notification
{
    public function __construct(public Reply $reply) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        // Customers without a password can't log in to see the bell: email only
        return $notifiable instanceof User && $notifiable->password !== null
            ? ['mail', 'database', 'broadcast']
            : ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ticket = $this->reply->ticket;

        return (new MailMessage)
            ->subject("New reply on {$ticket->number}: {$ticket->subject}")
            ->line("{$this->reply->author->name} replied:")
            ->line(Str::limit($this->reply->body, 500))
            ->action('View conversation', route('tickets.show', $ticket));
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        $ticket = $this->reply->ticket;

        return [
            'type' => 'new_reply',
            'ticket_id' => $ticket->id,
            'ticket_number' => $ticket->number,
            'subject' => $ticket->subject,
            'message' => "{$this->reply->author->name} replied to {$ticket->number}.",
        ];
    }
}
