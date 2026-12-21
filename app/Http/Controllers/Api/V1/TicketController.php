<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Customers\FindOrCreateCustomer;
use App\Actions\Tickets\CreateTicket;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreTicketRequest;
use App\Http\Resources\V1\TicketResource;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Ticket::class);

        $validated = $request->validate([
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $tickets = Ticket::query()
            ->visibleTo($request->user())
            ->when($validated['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->select(['id', 'number', 'subject', 'status', 'priority', 'category', 'customer_id', 'assignee_id', 'first_responded_at', 'created_at'])
            ->with(['customer:id,name,email', 'assignee:id,name,email', 'tags:id,name,color'])
            ->withCount('replies')
            ->latest()
            ->paginate($validated['per_page'] ?? 25)
            ->withQueryString();

        return TicketResource::collection($tickets);
    }

    public function show(Ticket $ticket): TicketResource
    {
        Gate::authorize('view', $ticket);

        $ticket->load(['customer:id,name,email', 'assignee:id,name,email', 'tags:id,name,color'])
            ->loadCount('replies');

        return new TicketResource($ticket);
    }

    public function store(
        StoreTicketRequest $request,
        FindOrCreateCustomer $findOrCreateCustomer,
        CreateTicket $createTicket,
    ): JsonResponse {
        $customer = $findOrCreateCustomer->handle(
            $request->user()->company_id,
            $request->validated('customer_email'),
            $request->validated('customer_name'),
        );

        $ticket = $createTicket->handle($customer, $request->safe()->only(['subject', 'body', 'tag_ids']));

        $ticket->load(['customer', 'tags'])->loadCount('replies');

        return (new TicketResource($ticket))->response()->setStatusCode(201);
    }
}
