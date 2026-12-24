<?php

namespace App\Enums;

enum CompanyPlan: string
{
    case Free = 'free';
    case Pro = 'pro';

    public function apiRequestsPerMinute(): int
    {
        return match ($this) {
            self::Free => 60,
            self::Pro => 1000,
        };
    }
}
