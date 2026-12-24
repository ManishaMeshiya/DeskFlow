<?php

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;

it('redirects a user without a company to onboarding', function () {
    $user = User::factory()->create(['company_id' => null]);

    $this->actingAs($user)->get('/dashboard')->assertRedirect('/onboarding');
});

it('creates a company and makes the user its owner', function () {
    $user = User::factory()->create(['company_id' => null]);

    $this->actingAs($user)
        ->post('/onboarding', ['name' => 'Acme Shoes', 'slug' => ''])
        ->assertRedirect('/dashboard');

    $user->refresh();

    expect($user->company->slug)->toBe('acme-shoes')
        ->and($user->role)->toBe(UserRole::Owner);
});

it('rejects reserved and duplicate slugs', function () {
    Company::factory()->create(['slug' => 'taken']);
    $user = User::factory()->create(['company_id' => null]);

    $this->actingAs($user)->post('/onboarding', ['name' => 'X', 'slug' => 'admin'])->assertSessionHasErrors('slug');
    $this->actingAs($user)->post('/onboarding', ['name' => 'X', 'slug' => 'taken'])->assertSessionHasErrors('slug');
});

it('forbids creating a second company', function () {
    $user = User::factory()->forCompany(Company::factory()->create())->create();

    $this->actingAs($user)->post('/onboarding', ['name' => 'Second', 'slug' => 'second'])->assertForbidden();
});
