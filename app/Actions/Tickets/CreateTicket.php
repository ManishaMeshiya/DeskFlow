<?php

namespace App\Actions\Tickets;

use App\Enums\TicketStatus;
use App\Events\TicketCreated;
use App\Jobs\ProcessAttachment;
use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CreateTicket
{
    /**
     * @param  array{subject: string, body: string, tag_ids?: list<int>}  $data
     */
    public function handle(User $customer, array $data, ?UploadedFile $file = null): Ticket
    {
        $storedPath = $file?->store("attachments/{$customer->company_id}", 'local');

        return DB::transaction(function () use ($customer, $data, $file, $storedPath) {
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
            if ($file !== null && $storedPath !== false) {
                $attachment = new Attachment(['original_name' => $file->getClientOriginalName()]);
                $attachment->company_id = $ticket->company_id;
                $attachment->user_id = $customer->id;
                $attachment->disk = 'local';
                $attachment->path = $storedPath;
                $attachment->mime_type = $file->getMimeType() ?? 'application/octet-stream';
                $attachment->size = $file->getSize();
                $attachment->attachable()->associate($ticket);
                $attachment->save();

                ProcessAttachment::dispatch($attachment);
            }

            TicketCreated::dispatch($ticket);   // after commit: agents never see a rolled-back ticket

            return $ticket;
        });
    }
}
