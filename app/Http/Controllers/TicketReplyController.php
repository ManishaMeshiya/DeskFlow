<?php

namespace App\Http\Controllers;

use App\Events\ReplyPosted;
use App\Models\Reply;
use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TicketReplyController extends Controller
{
    public function store(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('reply', $ticket);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:10000'],
        ]);

        $reply = new Reply(['body' => $validated['body']]);
        $reply->company_id = $ticket->company_id;
        $reply->ticket_id = $ticket->id;
        $reply->user_id = $request->user()->id;
        $reply->save();   // ReplyObserver sets first_responded_at for staff replies (Day 14)

        // Listeners still run; the broadcast skips the author's own socket (X-Socket-ID)
        broadcast(new ReplyPosted($reply))->toOthers();

        return back();
    }
}
