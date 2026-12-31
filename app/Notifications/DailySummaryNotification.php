<?php

namespace App\Notifications;

use App\Models\Company;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DailySummaryNotification extends Notification
{
    /** @param array<string, int|null> $stats */
    public function __construct(
        public Company $company,
        public string $date,
        public array $stats,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $avg = $this->stats['avg_first_response_minutes'];

        return (new MailMessage)
            ->subject("{$this->company->name}: your DeskFlow summary for {$this->date}")
            ->greeting("Good morning, {$notifiable->name}")
            ->line("New tickets: {$this->stats['created']}")
            ->line("Resolved: {$this->stats['resolved']}")
            ->line("SLA breaches: {$this->stats['breached']}")
            ->line("Open right now: {$this->stats['open_now']}")
            ->line('Average first response: '.($avg === null ? 'no responses yesterday' : "{$avg} minutes"))
            ->action('Open DeskFlow', route('tickets.index'));
    }
}
