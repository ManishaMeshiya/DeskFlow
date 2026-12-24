<?php

use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->owner = User::factory()->owner()->forCompany($this->company)->create();
    $this->customer = User::factory()->customer()->forCompany($this->company)->create();

    $this->ticket = Ticket::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
    ]);
});

it('lists tickets with a read token', function () {
    Sanctum::actingAs($this->owner, ['tickets:read']);

    $this->getJson('/api/v1/tickets')
        ->assertOk()
        ->assertJsonPath('data.0.id', $this->ticket->id)
        ->assertJsonStructure(['data', 'links', 'meta']);
});

it('rejects listing without the read ability', function () {
    Sanctum::actingAs($this->owner, ['tickets:write']);

    $this->getJson('/api/v1/tickets')->assertForbidden();
});

it('creates a ticket for a new customer with a write token', function () {
    Sanctum::actingAs($this->owner, ['tickets:write']);

    $this->postJson('/api/v1/tickets', [
        'subject' => 'Order never arrived',
        'body' => 'Nothing came after two weeks.',
        'customer_email' => 'rahul@example.com',
    ])
        ->assertCreated()
        ->assertJsonPath('data.customer.name', 'rahul');

    expect(User::where('email', 'rahul@example.com')->value('company_id'))->toBe($this->company->id);
});

it('hides internal fields from customers', function () {
    Sanctum::actingAs($this->customer, ['tickets:read']);

    $this->getJson("/api/v1/tickets/{$this->ticket->id}")
        ->assertOk()
        ->assertJsonMissingPath('data.priority')
        ->assertJsonMissingPath('data.assignee');
});

it('returns 401 without a token', function () {
    $this->getJson('/api/v1/tickets')->assertUnauthorized();
});

it('cannot see another company\'s ticket', function () {
    $other = Ticket::factory()->create();   // creates its own company
    Sanctum::actingAs($this->owner, ['tickets:read']);

    $this->getJson("/api/v1/tickets/{$other->id}")->assertNotFound();
});
