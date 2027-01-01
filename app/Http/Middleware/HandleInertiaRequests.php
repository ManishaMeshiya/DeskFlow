<?php

namespace App\Http\Middleware;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user?->only(['id', 'name', 'email', 'avatar', 'role', 'email_verified_at']),
                'company' => fn () => $user?->company ? [
                    'id' => $user->company->id,
                    'name' => $user->company->name,
                    'slug' => $user->company->slug,
                    'logo_url' => $user->company->logo_path
                        ? Storage::disk('public')->url($user->company->logo_path)
                        : null,
                ] : null,
                'can' => fn () => $user ? [
                    'manageTeam' => $user->can('manage-team'),
                    'viewReports' => $user->can('view-reports'),
                    'manageBilling' => $user->can('manage-billing'),
                    'manageApiTokens' => $user->can('manage-api-tokens'),
                ] : null,
            ],
            'notifications' => fn () => $user ? $this->notifications($user) : null,
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * The bell's data. A closure in share(), so a partial reload with
     * only: ['notifications'] runs just these two queries.
     *
     * @return array{unread_count: int, items: list<array{id: string, message: string, ticket_id: int|null, read: bool, created_at: string}>}
     */
    private function notifications(User $user): array
    {
        return [
            'unread_count' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()
                ->latest()
                ->limit(10)
                ->get(['id', 'data', 'read_at', 'created_at'])
                ->map(fn (DatabaseNotification $notification): array => [
                    'id' => $notification->id,
                    'message' => $notification->data['message'] ?? '',
                    'ticket_id' => $notification->data['ticket_id'] ?? null,
                    'read' => $notification->read_at !== null,
                    'created_at' => $notification->created_at->toIso8601String(),
                ])
                ->all(),
        ];
    }
}
