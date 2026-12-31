<?php

use App\Enums\TicketStatus;
use App\Jobs\CloseTicket;
use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Bus\PendingBatch;
use Illuminate\Support\Facades\Bus;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->agent = User::factory()->agent()->forCompany($this->company)->create();
    $customer = User::factory()->customer()->forCompany($this->company)->create();

    $this->tickets = Ticket::factory()->count(3)->open()->create([
        'company_id' => $this->company->id,
        'customer_id' => $customer->id,
    ]);
});

it('dispatches a batch of CloseTicket jobs', function () {
    Bus::fake();

    $this->actingAs($this->agent)
        ->post('/tickets/bulk-close', ['ticket_ids' => $this->tickets->pluck('id')->all()])
        ->assertRedirect();

    Bus::assertBatched(fn (PendingBatch $batch) => $batch->jobs->count() === 3
        && $batch->jobs->every(fn ($job) => $job instanceof CloseTicket));
});

it('closes the selected tickets', function () {
    // The sync queue runs the batch immediately in tests
    $this->actingAs($this->agent)
        ->post('/tickets/bulk-close', ['ticket_ids' => $this->tickets->pluck('id')->all()]);

    expect($this->tickets->fresh()->every(fn (Ticket $t) => $t->status === TicketStatus::Closed))->toBeTrue();
});

it('rejects tickets from another company', function () {
    $foreign = Ticket::factory()->create();   // creates its own company

    $this->actingAs($this->agent)
        ->post('/tickets/bulk-close', ['ticket_ids' => [$foreign->id]])
        ->assertSessionHasErrors('ticket_ids.0');
});

it('does not let customers bulk close', function () {
    $customer = $this->tickets->first()->customer;

    $this->actingAs($customer)
        ->post('/tickets/bulk-close', ['ticket_ids' => [$this->tickets->first()->id]])
        ->assertForbidden();
});
