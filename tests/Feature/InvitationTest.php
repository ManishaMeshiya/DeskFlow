<?php

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\TeamInvitation;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->owner = User::factory()->owner()->forCompany($this->company)->create();
});

function invitationFor(Company $company, string $email = 'arjun@example.com'): Invitation
{
    $invitation = new Invitation(['email' => $email, 'role' => UserRole::Agent]);
    $invitation->company_id = $company->id;
    $invitation->expires_at = now()->addHours(48);
    $invitation->save();

    return $invitation;
}

function signedUrlFor(Invitation $invitation): string
{
    return URL::temporarySignedRoute('invitations.show', $invitation->expires_at, ['invitation' => $invitation->id]);
}

it('lets an owner invite a teammate by email', function () {
    Notification::fake();

    $this->actingAs($this->owner)
        ->post('/team/invitations', ['email' => 'Arjun@Example.com', 'role' => 'agent'])
        ->assertRedirect();

    Notification::assertSentOnDemand(
        TeamInvitation::class,
        fn ($notification, $channels, AnonymousNotifiable $notifiable) => $notifiable->routes['mail'] === 'arjun@example.com',
    );
});

it('does not let an agent send invitations', function () {
    $agent = User::factory()->agent()->forCompany($this->company)->create();

    $this->actingAs($agent)
        ->post('/team/invitations', ['email' => 'x@example.com', 'role' => 'agent'])
        ->assertForbidden();
});

it('creates an agent in the inviting company when accepted', function () {
    $url = signedUrlFor(invitationFor($this->company));

    $this->post($url, [
        'name' => 'Arjun',
        'password' => 'Secret-password-123',
        'password_confirmation' => 'Secret-password-123',
    ])->assertRedirect('/dashboard');

    $user = User::where('email', 'arjun@example.com')->first();

    expect($user->company_id)->toBe($this->company->id)
        ->and($user->role)->toBe(UserRole::Agent)
        ->and($user->email_verified_at)->not->toBeNull();
});

it('rejects a tampered link', function () {
    $invitation = invitationFor($this->company);
    $url = signedUrlFor($invitation);

    $this->get(str_replace("/invitations/{$invitation->id}", '/invitations/999', $url))->assertForbidden();
});

it('rejects an expired link', function () {
    $url = signedUrlFor(invitationFor($this->company));

    $this->travel(49)->hours();

    $this->get($url)->assertForbidden();
});

it('cannot be accepted twice', function () {
    $url = signedUrlFor(invitationFor($this->company));
    $data = ['name' => 'Arjun', 'password' => 'Secret-password-123', 'password_confirmation' => 'Secret-password-123'];

    $this->post($url, $data);
    auth()->logout();

    $this->post($url, $data)->assertStatus(410);
});
