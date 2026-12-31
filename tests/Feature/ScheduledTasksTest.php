<?php

use App\Enums\TicketStatus;
use App\Events\SlaBreached;
use App\Jobs\SendDailySummary;
use App\Models\Company;
use App\Models\Reply;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\DailySummaryNotification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->owner = User::factory()->owner()->forCompany($this->company)->create();
});

it('flags unanswered tickets older than the SLA exactly once', function () {
    Event::fake([SlaBreached::class]);

    $late = Ticket::factory()->create([
        'company_id' => $this->company->id,
        'created_at' => now()->subHours(25),
        'first_responded_at' => null,
    ]);
    $recent = Ticket::factory()->create([
        'company_id' => $this->company->id,
        'created_at' => now()->subHours(2),
        'first_responded_at' => null,
    ]);

    $this->artisan('tickets:check-sla')->assertSuccessful();
    $this->artisan('tickets:check-sla')->assertSuccessful();   // second run

    Event::assertDispatchedTimes(SlaBreached::class, 1);
    expect($late->fresh()->sla_breached_at)->not->toBeNull()
        ->and($recent->fresh()->sla_breached_at)->toBeNull();
});

it('ignores tickets that already have a response', function () {
    Event::fake([SlaBreached::class]);

    Ticket::factory()->create([
        'company_id' => $this->company->id,
        'created_at' => now()->subHours(30),
        'first_responded_at' => now()->subHours(29),
    ]);

    $this->artisan('tickets:check-sla');

    Event::assertNotDispatched(SlaBreached::class);
});

it('auto-closes resolved tickets that have been quiet', function () {
    $quiet = Ticket::factory()->create([
        'company_id' => $this->company->id,
        'status' => TicketStatus::Resolved,
        'resolved_at' => now()->subDays(8),
    ]);
    $active = Ticket::factory()->create([
        'company_id' => $this->company->id,
        'status' => TicketStatus::Resolved,
        'resolved_at' => now()->subDays(8),
    ]);
    Reply::factory()->create([
        'company_id' => $this->company->id,
        'ticket_id' => $active->id,
        'user_id' => $active->customer_id,
        'created_at' => now()->subDay(),
    ]);

    $this->artisan('tickets:auto-close')->assertSuccessful();

    expect($quiet->fresh()->status)->toBe(TicketStatus::Closed)
        ->and($active->fresh()->status)->toBe(TicketStatus::Resolved);
});

it('changes nothing in dry-run mode', function () {
    $ticket = Ticket::factory()->create([
        'company_id' => $this->company->id,
        'status' => TicketStatus::Resolved,
        'resolved_at' => now()->subDays(8),
    ]);

    $this->artisan('tickets:auto-close --dry-run')
        ->expectsOutputToContain('Would close 1')
        ->assertSuccessful();

    expect($ticket->fresh()->status)->toBe(TicketStatus::Resolved);
});

it('queues one daily summary per active company', function () {
    Queue::fake();
    Company::factory()->create();   // a second company
    $inactive = Company::factory()->create(['is_active' => false]);

    $this->artisan('reports:daily-summary')->assertSuccessful();

    Queue::assertPushed(SendDailySummary::class, 2);
    Queue::assertPushedOn('mail', SendDailySummary::class);
    Queue::assertNotPushed(SendDailySummary::class, fn (SendDailySummary $job) => $job->companyId === $inactive->id);
});

it('counts a ticket opened at exactly local midnight in the new day only', function () {
    Notification::fake();
    config(['deskflow.report_timezone' => 'America/Halifax']);   // UTC-4 in winter

    Ticket::factory()->create([
        'company_id' => $this->company->id,
        'created_at' => '2026-12-30 04:00:00',   // 00:00 on the 30th in Halifax
    ]);

    dispatch_sync(new SendDailySummary($this->company->id, '2026-12-29'));
    dispatch_sync(new SendDailySummary($this->company->id, '2026-12-30'));

    Notification::assertSentTo($this->owner, DailySummaryNotification::class,
        fn (DailySummaryNotification $notification) => $notification->date === '2026-12-29' && $notification->stats['created'] === 0);
    Notification::assertSentTo($this->owner, DailySummaryNotification::class,
        fn (DailySummaryNotification $notification) => $notification->date === '2026-12-30' && $notification->stats['created'] === 1);
});

it('sends the summary to owners only once per day', function () {
    Notification::fake();

    $job = new SendDailySummary($this->company->id, now()->subDay()->toDateString());
    dispatch_sync($job);
    dispatch_sync($job);   // e.g. the scheduler fired twice

    Notification::assertSentToTimes($this->owner, DailySummaryNotification::class, 1);
});
