<?php

use App\Jobs\CloseTicket;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TeamInvitation;
use Illuminate\Support\Facades\Gate;

it('tags jobs with the company', function () {
    $ticket = Ticket::factory()->create();

    expect((new CloseTicket($ticket))->tags())
        ->toContain("company:{$ticket->company_id}")
        ->toContain("ticket:{$ticket->id}");
});

it('does not let company owners view Horizon', function () {
    config(['deskflow.platform_admins' => ['admin@deskflow.test']]);

    $owner = User::factory()->owner()->forCompany(Company::factory()->create())->create();

    expect(Gate::forUser($owner)->allows('viewHorizon'))->toBeFalse();
});

it('lets platform admins view Horizon', function () {
    config(['deskflow.platform_admins' => ['admin@deskflow.test']]);

    $admin = User::factory()->create(['email' => 'admin@deskflow.test']);

    expect(Gate::forUser($admin)->allows('viewHorizon'))->toBeTrue();
});

it('sends invitation emails on the mail queue', function () {
    $notification = new TeamInvitation(new Invitation, 'https://example.com');

    expect($notification->queue)->toBe('mail');
});
