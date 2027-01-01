<?php

use App\Http\Controllers\AcceptInvitationController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamInvitationController;
use App\Http\Controllers\TicketBulkCloseController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketReplyController;
use App\Http\Controllers\TicketSearchController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // Onboarding: logged in and verified, but no company required
    Route::get('onboarding', [OnboardingController::class, 'create'])->name('onboarding.create');
    Route::post('onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
    Route::get('reports', ReportController::class)
        ->middleware('can:view-reports')
        ->name('reports.index');
    Route::get('search/tickets', TicketSearchController::class)
        ->middleware('throttle:60,1')
        ->name('search.tickets');

    Route::middleware(['has.company', 'company.active'])->group(function () {
        Route::inertia('dashboard', 'dashboard')->name('dashboard');
        Route::get('team', [TeamController::class, 'index'])->name('team.index');
        Route::post('team/invitations', [TeamInvitationController::class, 'store'])->name('team.invitations.store');
        Route::delete('team/invitations/{invitation}', [TeamInvitationController::class, 'destroy'])->name('team.invitations.destroy');
        Route::post('team/invitations/{invitation}/resend', [TeamInvitationController::class, 'resend'])->name('team.invitations.resend');

        Route::resource('tickets', TicketController::class)->except('store');
        Route::post('tickets/{ticket}/assign-to-me', [TicketController::class, 'assignToMe'])->name('tickets.assign-to-me');
        Route::post('tickets', [TicketController::class, 'store'])
            ->middleware('throttle:tickets')
            ->name('tickets.store');
        Route::post('tickets/{ticket}/claim', [TicketController::class, 'claim'])->name('tickets.claim');
        Route::post('tickets/bulk-close', TicketBulkCloseController::class)->name('tickets.bulk-close');
        Route::post('tickets/{ticket}/replies', [TicketReplyController::class, 'store'])->name('tickets.replies.store');

        Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

        Route::get('attachments/{attachment}/{variant?}', [AttachmentController::class, 'show'])
            ->whereIn('variant', ['original', 'thumbnail'])
            ->name('attachments.show');
    });

});

Route::middleware('signed')->group(function () {
    Route::get('invitations/{invitation}', [AcceptInvitationController::class, 'show'])->name('invitations.show');
    Route::post('invitations/{invitation}', [AcceptInvitationController::class, 'store'])->name('invitations.accept');
});

require __DIR__.'/settings.php';
