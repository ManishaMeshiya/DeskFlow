<?php

use App\Events\ReplyPosted;
use App\Events\TicketCreated;
use App\Models\Company;
use App\Models\Reply;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->agent = User::factory()->agent()->forCompany($this->company)->create();
    $this->customer = User::factory()->customer()->forCompany($this->company)->create();

    $this->ticket = Ticket::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
    ]);
});

function channelCallback(string $pattern): Closure
{
    return Broadcast::getChannels()->get($pattern);
}

it('lets the ticket customer and staff join the ticket channel, but not other customers', function () {
    $otherCustomer = User::factory()->customer()->forCompany($this->company)->create();
    $authorize = channelCallback('ticket.{ticket}');

    expect($authorize($this->customer, $this->ticket))->toBeTrue()
        ->and($authorize($this->agent, $this->ticket))->toBeTrue()
        ->and($authorize($otherCustomer, $this->ticket))->toBeFalse();
});

it('keeps customers out of the staff presence channel', function () {
    $authorize = channelCallback('ticket.{ticket}.staff');

    expect($authorize($this->customer, $this->ticket))->toBeFalse()
        ->and($authorize($this->agent, $this->ticket))->toMatchArray(['id' => $this->agent->id]);
});

it('keeps other companies out of the company channel', function () {
    $outsider = User::factory()->agent()->forCompany(Company::factory()->create())->create();
    $authorize = channelCallback('company.{companyId}');

    expect($authorize($this->agent, (string) $this->company->id))->toBeTrue()
        ->and($authorize($outsider, (string) $this->company->id))->toBeFalse()
        ->and($authorize($this->customer, (string) $this->company->id))->toBeFalse();
});

it('broadcasts public replies to the ticket channel and internal notes to staff only', function () {
    $public = Reply::factory()->create(['company_id' => $this->company->id, 'ticket_id' => $this->ticket->id, 'user_id' => $this->agent->id, 'is_internal' => false]);
    $internal = Reply::factory()->create(['company_id' => $this->company->id, 'ticket_id' => $this->ticket->id, 'user_id' => $this->agent->id, 'is_internal' => true]);

    expect((new ReplyPosted($public))->broadcastOn()[0]->name)->toBe("private-ticket.{$this->ticket->id}")
        ->and((new ReplyPosted($internal))->broadcastOn()[0]->name)->toBe("presence-ticket.{$this->ticket->id}.staff");
});

it('only broadcasts the fields the UI needs', function () {
    $reply = Reply::factory()->create(['company_id' => $this->company->id, 'ticket_id' => $this->ticket->id, 'user_id' => $this->agent->id]);
    $payload = (new ReplyPosted($reply))->broadcastWith();

    expect($payload['reply'])->toHaveKeys(['id', 'body', 'is_internal', 'created_at', 'author'])
        ->not->toHaveKey('company_id');
});

it('announces new tickets', function () {
    Event::fake([TicketCreated::class]);

    $this->actingAs($this->customer)->post('/tickets', [
        'subject' => 'Printer on fire',
        'body' => 'Please help',
        'priority' => 'high',
    ]);

    Event::assertDispatched(TicketCreated::class);
});

it('announces a new ticket that has no priority yet', function () {
    $ticket = Ticket::factory()->create(['company_id' => $this->company->id, 'priority' => null]);

    expect((new TicketCreated($ticket))->broadcastWith()['ticket']['priority'])->toBeNull();
});
