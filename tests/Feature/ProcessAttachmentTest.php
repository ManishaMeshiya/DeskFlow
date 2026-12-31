<?php

use App\Jobs\ProcessAttachment;
use App\Models\Attachment;
use App\Models\Company;
use App\Models\Invitation;
use App\Models\User;
use App\Notifications\TeamInvitation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->company = Company::factory()->create();
    $this->customer = User::factory()->customer()->forCompany($this->company)->create();
});

it('queues attachment processing when a ticket is created with a file', function () {
    Queue::fake();
    Storage::fake('local');

    $this->actingAs($this->customer)->post('/tickets', [
        'subject' => 'Broken checkout',
        'body' => 'See the screenshot attached.',
        'attachment' => UploadedFile::fake()->image('screenshot.png', 3000, 2000),
    ])->assertRedirect();

    Queue::assertPushed(ProcessAttachment::class);
});

it('resizes large images and creates a thumbnail', function () {
    Storage::fake('local');

    $this->actingAs($this->customer)->post('/tickets', [
        'subject' => 'Broken checkout',
        'body' => 'See the screenshot attached.',
        'attachment' => UploadedFile::fake()->image('screenshot.png', 3000, 2000),
    ]);

    // With the "sync" queue in tests, the job already ran
    $attachment = Attachment::withoutGlobalScopes()->first();

    expect($attachment->status)->toBe('processed')
        ->and($attachment->thumbnail_path)->not->toBeNull();

    Storage::disk('local')->assertExists($attachment->thumbnail_path);

    [$width] = getimagesize(Storage::disk('local')->path($attachment->path));
    expect($width)->toBeLessThanOrEqual(1600);
});

it('queues team invitation emails', function () {
    Notification::fake();
    $owner = User::factory()->owner()->forCompany($this->company)->create();

    $this->actingAs($owner)->post('/team/invitations', ['email' => 'new@example.com', 'role' => 'agent']);

    Notification::assertSentOnDemand(TeamInvitation::class);
    expect(new TeamInvitation(new Invitation, 'https://x'))->toBeInstanceOf(ShouldQueue::class);
});
