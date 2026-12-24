<?php

use App\Models\Company;
use App\Models\User;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->owner = User::factory()->owner()->forCompany($this->company)->create();
    $this->agent = User::factory()->agent()->forCompany($this->company)->create();
    $this->customer = User::factory()->customer()->forCompany($this->company)->create();
});

it('only lets owners manage the team', function () {
    expect($this->owner->can('manage-team'))->toBeTrue()
        ->and($this->agent->can('manage-team'))->toBeFalse()
        ->and($this->customer->can('manage-team'))->toBeFalse();
});

it('only lets owners manage API tokens', function () {
    $this->actingAs($this->owner)->get('/settings/api-tokens')->assertOk();
    $this->actingAs($this->agent)->get('/settings/api-tokens')->assertForbidden();
    $this->actingAs($this->customer)->get('/settings/api-tokens')->assertForbidden();
});

it('blocks non-owners from sending invitations', function () {
    foreach ([$this->agent, $this->customer] as $user) {
        $this->actingAs($user)
            ->post('/team/invitations', ['email' => 'x@example.com', 'role' => 'agent'])
            ->assertForbidden();
    }
});

it('never exposes the Slack webhook URL when serializing a company', function () {
    $this->company->slack_webhook_url = 'https://hooks.slack.com/services/secret';
    $this->company->save();

    expect($this->company->fresh()->toArray())->not->toHaveKey('slack_webhook_url');
});

it('stores the Slack webhook URL encrypted', function () {
    $this->company->slack_webhook_url = 'https://hooks.slack.com/services/secret';
    $this->company->save();

    $raw = DB::table('companies')->where('id', $this->company->id)->value('slack_webhook_url');

    expect($raw)->not->toContain('hooks.slack.com')
        ->and($this->company->fresh()->slack_webhook_url)->toBe('https://hooks.slack.com/services/secret');
});
