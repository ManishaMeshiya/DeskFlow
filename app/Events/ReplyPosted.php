<?php

namespace App\Events;

use App\Models\Reply;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReplyPosted implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Reply $reply) {}

    /** @return list<Channel> */
    public function broadcastOn(): array
    {
        $ticketId = $this->reply->ticket_id;

        // Internal notes must never reach the customer's browser
        return $this->reply->is_internal
            ? [new PresenceChannel("ticket.{$ticketId}.staff")]
            : [new PrivateChannel("ticket.{$ticketId}")];
    }

    public function broadcastAs(): string
    {
        return 'reply.posted';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        $this->reply->loadMissing('author');

        return [
            'reply' => [
                'id' => $this->reply->id,
                'body' => $this->reply->body,
                'is_internal' => $this->reply->is_internal,
                'created_at' => $this->reply->created_at->toIso8601String(),
                'author' => [
                    'id' => $this->reply->author->id,
                    'name' => $this->reply->author->name,
                    'avatar' => $this->reply->author->avatar,
                ],
            ],
        ];
    }

    public function broadcastQueue(): string
    {
        return 'default';
    }
}
