<?php

namespace App\Http\Controllers;

use App\Jobs\CloseTicket;
use App\Models\Ticket;
use App\Tenancy\CurrentCompany;
use Illuminate\Bus\Batch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TicketBulkCloseController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ticket_ids' => ['required', 'array', 'min:1', 'max:100'],
            'ticket_ids.*' => [
                'integer',
                Rule::exists('tickets', 'id')->where('company_id', app(CurrentCompany::class)->id()),
            ],
        ]);

        $tickets = Ticket::query()
            ->visibleTo($request->user())
            ->whereIn('id', $validated['ticket_ids'])
            ->get();

        foreach ($tickets as $ticket) {
            Gate::authorize('update', $ticket);
        }

        $jobs = $tickets->map(fn (Ticket $ticket) => new CloseTicket($ticket))->all();
        $userId = $request->user()->id;

        $batch = Bus::batch($jobs)
            ->name("Close {$tickets->count()} tickets")
            ->allowFailures()
            ->finally(function (Batch $batch) use ($userId) {
                Log::info('Bulk close finished', [
                    'batch_id' => $batch->id,
                    'user_id' => $userId,
                    'processed' => $batch->processedJobs(),
                    'failed' => $batch->failedJobs,
                ]);
            })
            ->dispatch();

        // Remember this user's batch so the ticket list can show its progress
        $request->session()->put('bulk_close_batch_id', $batch->id);

        Inertia::flash('toast', ['type' => 'info', 'message' => "Closing {$tickets->count()} tickets…"]);

        return back();
    }
}
