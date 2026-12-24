<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class RateLimitServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->configureApiLimiter();
        $this->configureTicketLimiter();
    }

    private function configureApiLimiter(): void
    {
        RateLimiter::for('api', function (Request $request) {
            $user = $request->user();

            if ($user === null) {
                return Limit::perMinute(20)->by('api-guest:'.$request->ip());
            }

            $perMinute = $user->company->plan->apiRequestsPerMinute();

            // Key by the token itself (hashed, never the raw token)
            $tokenKey = sha1($request->bearerToken() ?? 'user:'.$user->id);

            $tooMany = fn (Request $request, array $headers) => response()->json([
                'message' => 'Too many requests. Please slow down.',
                'retry_after' => (int) ($headers['Retry-After'] ?? 60),
            ], 429, $headers);

            return [
                Limit::perMinute($perMinute)->by('api-token:'.$tokenKey)->response($tooMany),
                Limit::perMinute($perMinute * 3)->by('api-company:'.$user->company_id)->response($tooMany),
            ];
        });
    }

    private function configureTicketLimiter(): void
    {
        RateLimiter::for('tickets', function (Request $request) {
            $user = $request->user();

            return $user !== null
                ? Limit::perMinute(5)->by('tickets-user:'.$user->id)
                : Limit::perMinute(20)->by('tickets-ip:'.$request->ip());
        });
    }
}
