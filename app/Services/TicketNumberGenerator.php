<?php

namespace App\Services;

class TicketNumberGenerator
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        //
    }

    public function generate(string $slug, int $sequence): string
    {
        $prefix = strtoupper(substr($slug, 0, 4));

        return sprintf('%s-%05d', $prefix, $sequence);
    }
}
