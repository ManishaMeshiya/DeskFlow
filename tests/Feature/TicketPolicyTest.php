<?php

use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;

beforeEach(function () {
    $this->company = Company::factory()->create();

    $this->owner = User::factory()->owner()->forCompany($this->company)->create();
    $this->agent = User::factory()->agent()->forCompany($this->company)->create();
    $this->customer = User::factory()->customer()->forCompany($this->company)->create();
    $this->otherCustomer = User::factory()->customer()->forCompany($this->company)->create();

    $this->ticket = Ticket::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
    ]);
});

it('lets staff and the ticket\'s customer view it', function () {
    expect($this->owner->can('view', $this->ticket))->toBeTrue()
        ->and($this->agent->can('view', $this->ticket))->toBeTrue()
        ->and($this->customer->can('view', $this->ticket))->toBeTrue()
        ->and($this->otherCustomer->can('view', $this->ticket))->toBeFalse();
});

it('only lets owners delete tickets', function () {
    expect($this->owner->can('delete', $this->ticket))->toBeTrue()
        ->and($this->agent->can('delete', $this->ticket))->toBeFalse()
        ->and($this->customer->can('delete', $this->ticket))->toBeFalse();
});

it('denies everything to users of another company', function () {
    $outsider = User::factory()->owner()->forCompany(Company::factory()->create())->create();

    expect($outsider->can('view', $this->ticket))->toBeFalse()
        ->and($outsider->can('delete', $this->ticket))->toBeFalse();
});

it('returns 404 when a customer opens someone else\'s ticket', function () {
    $this->actingAs($this->otherCustomer)
        ->get("/tickets/{$this->ticket->id}")
        ->assertNotFound();
});

it('returns 403 when an agent tries to delete a ticket', function () {
    $this->actingAs($this->agent)
        ->delete("/tickets/{$this->ticket->id}")
        ->assertForbidden();

    expect($this->ticket->fresh()->trashed())->toBeFalse();
});

it('shows customers only their own tickets in the list', function () {
    Ticket::factory()->create(['company_id' => $this->company->id, 'customer_id' => $this->otherCustomer->id]);

    $this->actingAs($this->customer)
        ->get('/tickets')
        ->assertInertia(fn ($page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $this->ticket->id)
        );
});
