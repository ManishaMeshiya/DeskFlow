<?php

namespace App\Http\Controllers;

use App\Actions\Team\InviteTeamMember;
use App\Enums\UserRole;
use App\Http\Requests\StoreInvitationRequest;
use App\Models\Invitation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate as FacadesGate;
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
        FacadesGate::authorize('manage-team');

        $invitation->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Invitation cancelled.']);

        return back();
    }
}
