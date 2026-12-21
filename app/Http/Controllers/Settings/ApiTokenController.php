<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ApiTokenController extends Controller
{
    private const ABILITIES = ['tickets:read', 'tickets:write'];

    public function index(Request $request): Response
    {
        Gate::authorize('manage-api-tokens');

        return Inertia::render('settings/api-tokens', [
            'tokens' => $request->user()->tokens()
                ->latest()
                ->get(['id', 'name', 'abilities', 'last_used_at', 'expires_at', 'created_at']),
            'availableAbilities' => self::ABILITIES,
            'newToken' => $request->session()->get('newToken'),   // present only right after creation
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-api-tokens');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'abilities' => ['required', 'array', 'min:1'],
            'abilities.*' => [Rule::in(self::ABILITIES)],
        ]);

        $token = $request->user()->createToken(
            $validated['name'],
            $validated['abilities'],
            now()->addYear(),
        );

        return back()->with('newToken', $token->plainTextToken);
    }

    public function destroy(Request $request, int $tokenId): RedirectResponse
    {
        Gate::authorize('manage-api-tokens');

        $request->user()->tokens()->whereKey($tokenId)->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Token revoked.']);

        return back();
    }
}
