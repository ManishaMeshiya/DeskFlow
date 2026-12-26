<?php

namespace App\Jobs\Middleware;

use App\Tenancy\CurrentCompany;
use Closure;

class SetCurrentCompany
{
    public function __construct(private int $companyId) {}

    public function handle(object $job, Closure $next): void
    {
        $current = app(CurrentCompany::class);
        $current->set($this->companyId);

        try {
            $next($job);
        } finally {
            $current->set(null);
        }
    }
}
