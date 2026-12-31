<?php

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Notifications (bonus): only the user themselves
Broadcast::channel('App.Models.User.{id}', function (User $user, string $id) {
    return $user->id === (int) $id;
});

// Public replies and typing: the ticket's customer and company staff
Broadcast::channel('ticket.{ticket}', function (User $user, Ticket $ticket) {
    return $user->can('view', $ticket);
});

// Internal notes and "who's viewing": staff only (presence)
Broadcast::channel('ticket.{ticket}.staff', function (User $user, Ticket $ticket) {
    if (! $user->isStaff() || ! $user->can('view', $ticket)) {
        return false;
    }

    return [
        'id' => $user->id,
        'name' => $user->name,
        'avatar' => $user->avatar,
    ];
});

// New tickets: staff of that company
Broadcast::channel('company.{companyId}', function (User $user, string $companyId) {
    return $user->isStaff() && $user->company_id === (int) $companyId;
});
