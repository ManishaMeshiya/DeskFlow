<?php

use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Laravel\Scout\Jobs\MakeSearchable;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->agent = User::factory()->agent()->forCompany($this->company)->create();
    $this->customer = User::factory()->customer()->forCompany($this->company)->create();
});

it('finds tickets by subject', function () {
    Ticket::factory()->create(['company_id' => $this->company->id, 'subject' => 'Refund for invoice 88']);
    Ticket::factory()->create(['company_id' => $this->company->id, 'subject' => 'Login problem']);

    $this->actingAs($this->agent)
        ->getJson('/search/tickets?q=refund')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.subject', 'Refund for invoice 88');
});

it('never returns another company\'s tickets', function () {
    $other = Company::factory()->create();
    Ticket::factory()->create(['company_id' => $other->id, 'subject' => 'Refund please']);

    $this->actingAs($this->agent)
        ->getJson('/search/tickets?q=refund')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('limits customers to their own tickets', function () {
    $otherCustomer = User::factory()->customer()->forCompany($this->company)->create();

    Ticket::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'subject' => 'My refund',
    ]);
    Ticket::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $otherCustomer->id,
        'subject' => 'Their refund',
    ]);

    $this->actingAs($this->customer)
        ->getJson('/search/tickets?q=refund')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.subject', 'My refund');
});

it('puts the tenant filter into the search query itself', function () {
    $search = Ticket::searchFor($this->agent, 'anything');

    expect($search->wheres)->toContain([
        'field' => 'company_id',
        'operator' => '=',
        'value' => $this->company->id,
    ]);
});

it('includes company_id in the indexed document', function () {
    $ticket = Ticket::factory()->create(['company_id' => $this->company->id]);

    expect($ticket->toSearchableArray())
        ->toHaveKeys(['company_id', 'customer_id', 'subject', 'body', 'customer_name']);
});

it('requires at least two characters', function () {
    $this->actingAs($this->agent)
        ->getJson('/search/tickets?q=r')
        ->assertUnprocessable();
});

it('queues index updates on the scout queue', function () {
    Queue::fake();

    Ticket::factory()->create(['company_id' => $this->company->id]);

    Queue::assertPushedOn('scout', MakeSearchable::class);
});

it('indexes inline when scout queueing is disabled', function () {
    config(['scout.queue' => false]);
    Queue::fake();

    Ticket::factory()->create(['company_id' => $this->company->id]);

    Queue::assertNotPushed(MakeSearchable::class);
});
