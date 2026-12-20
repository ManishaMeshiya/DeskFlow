<?php

namespace App\Http\Controllers;

use App\Http\Requests\AcceptInvitationRequest;
use App\Models\Invitation;
use App\Models\User;
use App\Tenancy\TenantScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AcceptInvitationController extends Controller
{
    public function show(Request $request, string $invitation): Response
    {
        $invitation = $this->find($invitation);

        if (! $invitation->isPending()) {
            return Inertia::render('invitations/invalid');
        }

        $existingUser = User::where('email', $invitation->email)->first();

        return Inertia::render('invitations/accept', [
            'invitation' => [
                'email' => $invitation->email,
                'role' => $invitation->role->value,
                'company' => $invitation->company->name,
            ],
            'acceptUrl' => $request->fullUrl(),
            'hasAccount' => $existingUser !== null,
            'loggedInAsInvitee' => $request->user()?->email === $invitation->email,
        ]);
    }

    public function store(AcceptInvitationRequest $request, string $invitation): RedirectResponse
    {
        $user = DB::transaction(function () use ($request, $invitation) {
            // Lock the row so a double click can't accept the same invitation twice
            $invitation = Invitation::withoutGlobalScope(TenantScope::class)
                ->lockForUpdate()
                ->findOrFail($invitation);

            abort_unless($invitation->isPending(), 410, 'This invitation is no longer valid.');

            $user = $request->user();

            if ($user !== null) {
                // Joining with an existing account: must be the invited email, with no company yet
                abort_unless($user->email === $invitation->email && $user->company_id === null, 403);
            } else {
                abort_if(User::where('email', $invitation->email)->exists(), 409, 'Please log in to accept this invitation.');

                $user = new User([
                    'name' => $request->validated('name'),
                    'email' => $invitation->email,
                    'password' => $request->validated('password'),
                ]);
                $user->email_verified_at = now();   // they proved ownership by clicking the emailed link
            }

            $user->company_id = $invitation->company_id;
            $user->role = $invitation->role;
            $user->save();

            $invitation->accepted_at = now();
            $invitation->save();

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Welcome to {$user->company->name}!"]);

        return redirect()->route('dashboard');
    }

    private function find(string $id): Invitation
    {
        // Safe to skip the tenant scope here: the signed middleware already verified this exact URL
        return Invitation::withoutGlobalScope(TenantScope::class)->findOrFail($id);
    }
}
