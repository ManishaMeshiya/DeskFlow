<?php

namespace App\Http\Controllers;

use App\Actions\Team\InviteTeamMember;
use App\Enums\UserRole;
use App\Http\Requests\StoreInvitationRequest;
use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;

class TeamInvitationController extends Controller
{
    public function store(StoreInvitationRequest $request, InviteTeamMember $invite): RedirectResponse
    {
        $invitation = $invite->handle(
            $request->user(),
            $request->validated('email'),
            UserRole::from($request->validated('role')),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => "Invitation sent to {$invitation->email}."]);

        return back();
    }

    public function destroy(Request $request, Invitation $invitation): RedirectResponse
    {
        Gate::authorize('manage-team');

        $invitation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Invitation cancelled.']);

        return back();
    }

    public function resend(Request $request, Invitation $invitation, InviteTeamMember $invite): RedirectResponse
    {
        Gate::authorize('manage-team');

        $key = "resend-invitation:{$invitation->company_id}:{$invitation->email}";

        $sent = RateLimiter::attempt(
            $key,
            3,
            fn () => $invite->handle($request->user(), $invitation->email, $invitation->role),
            3600,
        );

        if (! $sent) {
            $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => "This invitation was resent too many times. Try again in {$minutes} minutes.",
            ]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Invitation resent to {$invitation->email}."]);

        return back();
    }
}
