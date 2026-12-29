<?php

namespace App\Events;

use App\Models\Reply;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Someone replied to a ticket (a public reply or an internal note).
 */
class ReplyPosted implements ShouldDispatchAfterCommit
{
    use Dispatchable, SerializesModels;

    public function __construct(public Reply $reply) {}
}
