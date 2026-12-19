<?php

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

function fakeGoogleUser(array $overrides = []): void
{
    $data = array_merge([
        'id' => 'google-123',
        'email' => 'priya@gmail.com',
        'name' => 'Priya Sharma',
        'avatar' => 'https://example.com/avatar.jpg',
        'email_verified' => true,
    ], $overrides);

    $user = (new SocialiteUser)
        ->setRaw(['email_verified' => $data['email_verified']])
        ->map([
            'id' => $data['id'],
            'email' => $data['email'],
            'name' => $data['name'],
            'avatar' => $data['avatar'],
        ]);

    Socialite::shouldReceive('driver->user')->andReturn($user);
}

it('creates a new verified user and sends them to onboarding', function () {
    fakeGoogleUser();

    $this->get('/auth/google/callback?code=fake')->assertRedirect('/dashboard');

    $user = User::where('email', 'priya@gmail.com')->first();

    expect($user->google_id)->toBe('google-123')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->password)->toBeNull();

    $this->assertAuthenticatedAs($user);
});

it('links Google to an existing verified account', function () {
    $existing = User::factory()->create(['email' => 'priya@gmail.com']);
    fakeGoogleUser();

    $this->get('/auth/google/callback?code=fake');

    expect($existing->refresh()->google_id)->toBe('google-123');
    $this->assertAuthenticatedAs($existing);
});

it('removes the password of an unverified account before linking it', function () {
    $existing = User::factory()->unverified()->create(['email' => 'priya@gmail.com']);
    fakeGoogleUser();

    $this->get('/auth/google/callback?code=fake');

    $existing->refresh();

    expect($existing->password)->toBeNull()
        ->and($existing->email_verified_at)->not->toBeNull();
});

it('refuses a Google account with an unverified email', function () {
    User::factory()->create(['email' => 'priya@gmail.com']);
    fakeGoogleUser(['email_verified' => false]);

    $this->get('/auth/google/callback?code=fake')
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('handles the user cancelling consent', function () {
    $this->get('/auth/google/callback?error=access_denied')
        ->assertRedirect('/login')
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});
