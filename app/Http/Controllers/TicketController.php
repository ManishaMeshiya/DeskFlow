<?php

namespace App\Http\Controllers;

use App\Actions\Tickets\ClaimTicket;
use App\Actions\Tickets\CreateTicket;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Events\TicketAssigned;
use App\Http\Requests\TicketIndexRequest;
use App\Models\Activity;
use App\Models\Attachment;
use App\Models\Reply;
use App\Models\Ticket;
use App\Support\CompanyStats;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TicketController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(TicketIndexRequest $request): Response
    {
        Gate::authorize('viewAny', Ticket::class);
        $user = $request->user();
        $filters = $request->validated();
        $tickets = Ticket::query()
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->status(TicketStatus::from($status)))
            ->when($filters['priority'] ?? null, fn ($q, $priority) => $q->priority(TicketPriority::from($priority)))
            ->when($filters['assignee'] ?? null, function ($q, $assignee) use ($user) {
                match ($assignee) {
                    'me' => $q->assignedTo($user),
                    'unassigned' => $q->unassigned(),
                    default => $q->assignedTo((int) $assignee),
                };
            })
            ->when($filters['search'] ?? null, fn ($q, $term) => $q->searchTerm($term))
            ->select(['id', 'number', 'subject', 'status', 'priority', 'customer_id', 'assignee_id', 'created_at'])
            ->visibleTo($user)
            ->with(
                ['customer:id,name',
                    'assignee:id,name',
                    'latestReply:replies.id,replies.ticket_id,replies.body,replies.created_at',
                    'tags:id,name,color'])
            ->withCount('replies')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('tickets/index', [
            'tickets' => $tickets,
            'filters' => [
                'status' => $filters['status'] ?? '',
                'priority' => $filters['priority'] ?? '',
                'assignee' => $filters['assignee'] ?? '',
                'search' => $filters['search'] ?? '',
            ],
            'agents' => $user->company->users()
                ->where('role', UserRole::Agent)
                ->orderBy('name')
                ->get(['id', 'name']),
            'statuses' => collect(TicketStatus::cases())->map(fn (TicketStatus $s) => [
                'value' => $s->value,
                'label' => $s->label(),
            ]),
            'can' => [
                'create' => $user->can('create', Ticket::class),
                'bulkClose' => $user->isStaff(),
            ],
            'bulkClose' => fn () => $this->bulkCloseProgress($request),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        Gate::authorize('create', Ticket::class);

        return Inertia::render('tickets/create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, CreateTicket $createTicket): RedirectResponse
    {
        Gate::authorize('create', Ticket::class);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:10000'],
            'attachment' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,pdf', 'max:5120'],
        ]);

        $ticket = $createTicket->handle(
            $request->user(),
            Arr::only($validated, ['subject', 'body']),
            $request->file('attachment'),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => "Ticket {$ticket->number} created."]);

        return redirect()->route('tickets.show', $ticket);
    }

    /**
     * Display the specified resource.
     */
    public function show(Ticket $ticket, Request $request): Response
    {
        Gate::authorize('view', $ticket);
        $user = $request->user();
        $activities = Activity::query()
            ->where(function ($query) use ($ticket) {
                $query->whereMorphedTo('subject', $ticket)
                    ->orWhereHasMorph('subject', [Reply::class], fn ($q) => $q->where('ticket_id', $ticket->id));
            })
            ->with('causer:id,name')
            ->oldest()
            ->get(['id', 'event', 'description', 'properties', 'user_id', 'created_at']);

        return Inertia::render('tickets/show', [
            'ticket' => $ticket->only(['id', 'number', 'subject', 'body', 'status', 'priority', 'created_at']),
            'activities' => $activities,
            'assignee' => $ticket->assignee?->only(['id', 'name']),
            'attachments' => $ticket->attachments()
                ->get(['id', 'original_name', 'mime_type', 'status', 'thumbnail_path'])
                ->map(fn (Attachment $a) => [
                    'id' => $a->id,
                    'name' => $a->original_name,
                    'is_image' => str_starts_with($a->mime_type, 'image/'),
                    'status' => $a->status,
                    'url' => route('attachments.show', $a),
                    'thumbnail_url' => $a->thumbnail_path ? route('attachments.show', [$a, 'thumbnail']) : null,
                ]),
            'replies' => $ticket->replies()
                ->with('author:id,name')
                ->when(! $user->isStaff(), fn ($q) => $q->where('is_internal', false))
                ->oldest()
                ->get(['id', 'body', 'is_internal', 'user_id', 'created_at']),
            'can' => [
                'update' => $user->can('update', $ticket),
                'assign' => $user->can('assign', $ticket),
                'delete' => $user->can('delete', $ticket),
                'claim' => $user->can('assign', $ticket) && $ticket->assignee_id === null,
                'reply' => $user->isStaff(),
            ],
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
    public function destroy(Ticket $ticket): RedirectResponse
    {
        Gate::authorize('delete', $ticket);

        $ticket->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Ticket {$ticket->number} deleted."]);

        return redirect()->route('tickets.index');
    }

    public function assignToMe(Request $request, Ticket $ticket)
    {
        Gate::authorize('assign', $ticket);

        $ticket->assignee_id = $request->user()->id;
        $ticket->save();   // the observer records an "assigned" activity (Day 12)

        if ($ticket->wasChanged('assignee_id')) {
            TicketAssigned::dispatch($ticket, $request->user());
            CompanyStats::forget($ticket->company_id);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Ticket assigned to you.']);

        return back();
    }

    public function claim(Request $request, Ticket $ticket, ClaimTicket $claimTicket): RedirectResponse
    {
        Gate::authorize('assign', $ticket);   // staff of this company (Day 18 policy)

        $takenBy = $claimTicket->handle($ticket, $request->user());

        if ($takenBy !== null) {
            return back()->withErrors(['claim' => "{$takenBy} already claimed this ticket."]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'You claimed this ticket.']);

        return back();
    }

    /**
     * @return array{total: int, processed: int, failed: int, progress: int, finished: bool}|null
     */
    private function bulkCloseProgress(Request $request): ?array
    {
        $batchId = $request->session()->get('bulk_close_batch_id');
        $batch = $batchId ? Bus::findBatch($batchId) : null;

        if ($batch === null) {
            return null;
        }

        if ($batch->finished()) {
            $request->session()->forget('bulk_close_batch_id');   // show the final result once
        }

        return [
            'total' => $batch->totalJobs,
            'processed' => $batch->processedJobs(),
            'failed' => $batch->failedJobs,
            'progress' => $batch->progress(),
            'finished' => $batch->finished(),
        ];
    }
}
