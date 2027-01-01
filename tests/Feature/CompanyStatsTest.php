<?php

use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;
use App\Support\CompanyStats;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->owner = User::factory()->owner()->forCompany($this->company)->create();
    $this->stats = app(CompanyStats::class);
});

it('serves stats from the cache until something invalidates them', function () {
    Ticket::factory()->create(['company_id' => $this->company->id]);
    expect($this->stats->get($this->company->id)['open'])->toBe(1);

    // A raw insert bypasses the observer: the cached value is (correctly) still served
    $template = Ticket::factory()->make(['company_id' => $this->company->id]);
    DB::table('tickets')->insert(array_merge(
        $template->getAttributes(),
        ['number' => 'RAW-1', 'created_at' => now(), 'updated_at' => now()],
    ));
    expect($this->stats->get($this->company->id)['open'])->toBe(1);

    // An Eloquent create fires the observer, which invalidates the cache
    Ticket::factory()->create(['company_id' => $this->company->id]);
    expect($this->stats->get($this->company->id)['open'])->toBe(3);
});

it('keeps each company in its own cache key', function () {
    $other = Company::factory()->create();
    Ticket::factory()->count(2)->create(['company_id' => $this->company->id]);
    Ticket::factory()->count(5)->create(['company_id' => $other->id]);

    expect($this->stats->get($this->company->id)['open'])->toBe(2)
        ->and($this->stats->get($other->id)['open'])->toBe(5)
        ->and(Cache::has(CompanyStats::key($this->company->id)))->toBeTrue()
        ->and(Cache::has(CompanyStats::key($other->id)))->toBeTrue();
});

it('invalidates when a ticket is claimed with the atomic update', function () {
    $agent = User::factory()->agent()->forCompany($this->company)->create();
    $ticket = Ticket::factory()->create(['company_id' => $this->company->id, 'assignee_id' => null]);

    expect($this->stats->get($this->company->id)['unassigned'])->toBe(1);

    $this->actingAs($agent)->post("/tickets/{$ticket->id}/claim");

    expect($this->stats->get($this->company->id)['unassigned'])->toBe(0);
});

it('fills every one of the last 14 days', function () {
    expect($this->stats->get($this->company->id)['per_day'])->toHaveCount(14);
});

it('renders the reports page and loads stats as a deferred prop', function () {
    $this->actingAs($this->owner)
        ->get('/reports')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('reports/index')
            ->missing('stats')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->has('stats.open')
                ->has('stats.per_day', 14)
            )
        );
});

it('forbids non-owners', function () {
    $agent = User::factory()->agent()->forCompany($this->company)->create();

    $this->actingAs($agent)->get('/reports')->assertForbidden();
});
