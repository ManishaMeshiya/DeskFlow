<?php

use App\Enums\CompanyPlan;
use App\Models\Company;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

it('limits ticket submissions to 5 per minute per user', function () {
    $customer = User::factory()->customer()->forCompany(Company::factory()->create())->create();
    $data = ['subject' => 'Help', 'body' => 'Something is wrong with my order.'];

    foreach (range(1, 5) as $i) {
        $this->actingAs($customer)->post('/tickets', $data)->assertRedirect();
    }

    $this->actingAs($customer)->post('/tickets', $data)->assertTooManyRequests();
});

it('gives free companies 60 API requests per minute', function () {
    $owner = User::factory()->owner()->forCompany(Company::factory()->create())->create();
    Sanctum::actingAs($owner, ['tickets:read']);

    $this->getJson('/api/v1/tickets')->assertHeader('X-RateLimit-Limit', 60);
});

it('gives pro companies 1000 API requests per minute', function () {
    $company = Company::factory()->create();
    $company->plan = CompanyPlan::Pro;
    $company->save();

    $owner = User::factory()->owner()->forCompany($company)->create();
    Sanctum::actingAs($owner, ['tickets:read']);

    $this->getJson('/api/v1/tickets')->assertHeader('X-RateLimit-Limit', 1000);
});

it('returns a JSON 429 with retry_after when the API limit is reached', function () {
    $owner = User::factory()->owner()->forCompany(Company::factory()->create())->create();
    Sanctum::actingAs($owner, ['tickets:read']);

    foreach (range(1, 60) as $i) {
        $this->getJson('/api/v1/tickets');
    }

    $this->getJson('/api/v1/tickets')
        ->assertTooManyRequests()
        ->assertJsonStructure(['message', 'retry_after']);
});
