<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class GateServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::define('manage-billing', fn (User $user) => $user->isOwner());
        Gate::define('manage-team', fn (User $user) => $user->isOwner());
        Gate::define('manage-api-tokens', fn (User $user) => $user->isOwner());
        Gate::define('view-reports', fn (User $user) => $user->isOwner());
    }
}
