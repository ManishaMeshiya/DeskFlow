<?php

namespace App\Jobs;

use App\Enums\TicketStatus;
use App\Jobs\Middleware\SetCurrentCompany;
use App\Models\Ticket;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CloseTicket implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 3;

    public array $backoff = [5, 30];

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Ticket $ticket) {}

    /** @return list<object> */
    public function middleware(): array
    {
        return [new SetCurrentCompany($this->ticket->company_id)];
    }

    public function tags(): array
    {
        return [
            'company:'.$this->ticket->company_id,
            'ticket:'.$this->ticket->id,
        ];
    }

    public function handle(): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        if ($this->ticket->status === TicketStatus::Closed) {
            return;   // already closed: nothing to do (idempotent)
        }

        $this->ticket->status = TicketStatus::Closed;
        $this->ticket->resolved_at ??= now();
        $this->ticket->save();   // the observer records "changed the status" (Day 12)
    }
}
