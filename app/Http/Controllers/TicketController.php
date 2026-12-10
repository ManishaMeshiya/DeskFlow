<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        $tickets = Ticket::query()
            ->where('company_id', Auth::user()->company_id)
            ->with(['customer:id,name', 'assignee:id,name', 'latestReply', 'tags:id,name,color'])
            ->withCount('replies')
            ->latest()
            ->limit(25)
            ->get();

        return Inertia::render('tickets/index', [
            'tickets' => $tickets,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): void
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): void
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Ticket $ticket): Response
    {
        abort_unless($ticket->company_id === auth()->user()->company_id, 404);

        return Inertia::render('tickets/show', [
            'ticket' => $ticket->only(['id', 'number', 'subject', 'body', 'status', 'priority', 'created_at']),
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id): void
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): void
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id): void
    {
        //
    }
}
