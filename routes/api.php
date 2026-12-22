<?php

use App\Http\Controllers\Api\V1\TicketController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(['auth:sanctum', 'throttle:api'])
    ->group(function () {
        Route::get('tickets', [TicketController::class, 'index'])
            ->middleware('abilities:tickets:read')->name('tickets.index');

        Route::get('tickets/{ticket}', [TicketController::class, 'show'])
            ->middleware('abilities:tickets:read')->name('tickets.show');

        Route::post('tickets', [TicketController::class, 'store'])
            ->middleware('abilities:tickets:write')->name('tickets.store');
    });
