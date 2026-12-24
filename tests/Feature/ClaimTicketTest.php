<?php

use App\Actions\Tickets\ClaimTicket;
use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->arjun = User::factory()->agent()->forCompany($this->company)->create(['name' => 'Arjun']);
    $this->meera = User::factory()->agent()->forCompany($this->company)->create(['name' => 'Meera']);
    $customer = User::factory()->customer()->forCompany($this->company)->create();

    $this->ticket = Ticket::factory()->create([
        'company_id' => $this->company->id,
        'customer_id' => $customer->id,
        'assignee_id' => null,
    ]);
});

it('lets an agent claim an unassigned ticket', function () {
    $this->actingAs($this->arjun)->post("/tickets/{$this->ticket->id}/claim")->assertRedirect();

    expect($this->ticket->fresh()->assignee_id)->toBe($this->arjun->id);
});

it('refuses to claim a ticket that is already assigned', function () {
    $this->ticket->assignee_id = $this->meera->id;
    $this->ticket->save();

    $this->actingAs($this->arjun)
        ->post("/tickets/{$this->ticket->id}/claim")
        ->assertSessionHasErrors(['claim' => 'Meera already claimed this ticket.']);

    expect($this->ticket->fresh()->assignee_id)->toBe($this->meera->id);
});

it('refuses while another request holds the claim lock', function () {
    $otherRequestsLock = Cache::lock("ticket:{$this->ticket->id}:claim", 10);
    $otherRequestsLock->get();   // simulate Meera's request, mid-claim

    $result = app(ClaimTicket::class)->handle($this->ticket, $this->arjun);

    expect($result)->toBe('another agent')
        ->and($this->ticket->fresh()->assignee_id)->toBeNull();

    $otherRequestsLock->release();
});

it('uses a stale model safely by re-reading inside the lock', function () {
    $stale = Ticket::find($this->ticket->id);   // loaded while unassigned

    // Meera claims it after $stale was loaded
    Ticket::whereKey($this->ticket->id)->update(['assignee_id' => $this->meera->id]);

    $result = app(ClaimTicket::class)->handle($stale, $this->arjun);

    expect($result)->toBe('Meera');
});
