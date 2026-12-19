<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\TicketController;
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

    Route::middleware(['has.company', 'company.active'])->group(function () {
        Route::inertia('dashboard', 'dashboard')->name('dashboard');
        Route::resource('tickets', TicketController::class);
    });

});

require __DIR__.'/settings.php';
