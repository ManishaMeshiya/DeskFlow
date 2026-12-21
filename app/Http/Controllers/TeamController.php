<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeamController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $company = $user->company;

        return Inertia::render('team/index', [
            'members' => $company->users()
                ->whereIn('role', [UserRole::Owner, UserRole::Agent])
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'role']),
            'invitations' => $user->isOwner()
                ? $company->invitations()->pending()->latest()->get(['id', 'email', 'role', 'expires_at'])
                : [],
            'canInvite' => $user->can('manage-team'),
        ]);
    }
}
