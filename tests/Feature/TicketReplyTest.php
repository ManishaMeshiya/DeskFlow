<?php

use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;

it('lets the ticket customer reply but not another customer', function () {
    $company = Company::factory()->create();
    $customer = User::factory()->customer()->forCompany($company)->create();
    $other = User::factory()->customer()->forCompany($company)->create();
    $ticket = Ticket::factory()->create(['company_id' => $company->id, 'customer_id' => $customer->id]);

    $this->actingAs($customer)->post("/tickets/{$ticket->id}/replies", ['body' => 'Any update?'])->assertRedirect();
    $this->actingAs($other)->post("/tickets/{$ticket->id}/replies", ['body' => 'Hi'])->assertNotFound();

    expect($ticket->replies()->count())->toBe(1);
});
