<?php

use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->companyA = Company::factory()->create(['name' => 'SoleMate', 'slug' => 'solemate']);
    $this->companyB = Company::factory()->create(['name' => 'TechNova', 'slug' => 'technova']);

    $this->agentA = User::factory()->agent()->forCompany($this->companyA)->create();
    $customerA = User::factory()->customer()->forCompany($this->companyA)->create();
    $customerB = User::factory()->customer()->forCompany($this->companyB)->create();

    $this->ticketA = Ticket::factory()->create([
        'company_id' => $this->companyA->id,
        'customer_id' => $customerA->id,
        'subject' => 'Refund for order 100',
    ]);
    $this->ticketB = Ticket::factory()->create([
        'company_id' => $this->companyB->id,
        'customer_id' => $customerB->id,
        'subject' => 'Refund for order 200',
    ]);
});

it('only lists tickets from the agent\'s own company', function () {
    $this->actingAs($this->agentA)
        ->get(route('tickets.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('tickets/index')
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $this->ticketA->id)
        )
        ->assertSee($this->ticketA->subject)
        ->assertDontSee($this->ticketB->subject);
});

it('does not leak other companies\' tickets through search', function () {
    $this->actingAs($this->agentA)
        ->get(route('tickets.index', ['search' => 'refund']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('tickets.data', 1)
            ->where('tickets.data.0.id', $this->ticketA->id)
        );
});

it('returns 404 when opening another company\'s ticket', function () {
    $this->actingAs($this->agentA)
        ->get("/tickets/{$this->ticketB->id}")
        ->assertNotFound();
});

it('fills company_id automatically from the logged-in user', function () {
    $this->actingAs($this->agentA);

    $ticket = new Ticket(['subject' => 'New ticket', 'body' => 'Body text']);
    $ticket->customer_id = $this->agentA->id;
    $ticket->save();

    expect($ticket->company_id)->toBe($this->companyA->id)
        ->and($ticket->number)->toStartWith('SOLE-');
});

it('hides another company\'s tickets from direct Eloquent queries', function () {
    $this->actingAs($this->agentA);

    expect(Ticket::count())->toBe(1)
        ->and(Ticket::find($this->ticketB->id))->toBeNull();
});
