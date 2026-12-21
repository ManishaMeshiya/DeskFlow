<?php

namespace App\Actions\Tickets;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateTicket
{
    /**
     * @param  array{subject: string, body: string, tag_ids?: list<int>}  $data
     */
    public function handle(User $customer, array $data): Ticket
    {
        return DB::transaction(function () use ($customer, $data) {
            $ticket = new Ticket([
                'subject' => $data['subject'],
                'body' => $data['body'],
            ]);
            $ticket->customer_id = $customer->id;
            $ticket->status = TicketStatus::Open;
            $ticket->save();   // observer: number (creating) + "opened" activity (created)

            if (! empty($data['tag_ids'])) {
                $ticket->tags()->sync($data['tag_ids']);
            }

            return $ticket;
        });
    }
}
