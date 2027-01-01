<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TicketSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $tickets = Ticket::searchFor($request->user(), $validated['q'])
            ->query(fn ($query) => $query->with('customer:id,name'))
            ->take(8)
            ->get();

        return response()->json([
            'data' => $tickets->map(fn (Ticket $ticket) => [
                'id' => $ticket->id,
                'number' => $ticket->number,
                'subject' => $ticket->subject,
                'status' => $ticket->status->value,
                'customer_name' => $ticket->customer?->name,
            ])->values(),
        ]);
    }
}
