<?php

use App\Events\ReplyPosted;
use App\Events\TicketAssigned;
use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\NewReplyNotification;
use App\Notifications\TicketAssignedNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->owner = User::factory()->owner()->forCompany($this->company)->create();
    $this->agent = User::factory()->agent()->forCompany($this->company)->create();
    $this->customer = User::factory()->customer()->forCompany($this->company)->create();

    $this->ticket = Ticket::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $this->customer->id,
        'assignee_id' => $this->agent->id,
    ]);
});

it('dispatches ReplyPosted when someone replies', function () {
    Event::fake([ReplyPosted::class]);

    $this->actingAs($this->customer)->post("/tickets/{$this->ticket->id}/replies", ['body' => 'Any news?']);

    Event::assertDispatched(ReplyPosted::class);
});

it('notifies the assigned agent when the customer replies', function () {
    Notification::fake();

    $this->actingAs($this->customer)->post("/tickets/{$this->ticket->id}/replies", ['body' => 'Any news?']);

    Notification::assertSentTo($this->agent, NewReplyNotification::class);
    Notification::assertNotSentTo($this->customer, NewReplyNotification::class);
});

it('notifies the customer when an agent replies', function () {
    Notification::fake();

    $this->actingAs($this->agent)->post("/tickets/{$this->ticket->id}/replies", ['body' => 'We are on it.']);

    Notification::assertSentTo($this->customer, NewReplyNotification::class);
});

it('notifies an agent assigned by someone else, but not on self-assignment', function () {
    Notification::fake();

    TicketAssigned::dispatch($this->ticket, $this->owner);
    Notification::assertSentTo($this->agent, TicketAssignedNotification::class);

    Notification::fake();   // reset

    TicketAssigned::dispatch($this->ticket, $this->agent);
    Notification::assertNothingSent();
});

it('marks a notification as read and opens the ticket', function () {
    $this->agent->notify(new TicketAssignedNotification($this->ticket, $this->owner));
    $notification = $this->agent->notifications()->first();

    $this->actingAs($this->agent)
        ->post("/notifications/{$notification->id}/read")
        ->assertRedirect("/tickets/{$this->ticket->id}");

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('cannot mark another user\'s notification as read', function () {
    $this->agent->notify(new TicketAssignedNotification($this->ticket, $this->owner));
    $notification = $this->agent->notifications()->first();

    $this->actingAs($this->customer)
        ->post("/notifications/{$notification->id}/read")
        ->assertNotFound();
});
