<?php

namespace App\Tenancy;

use App\Models\Company;

class CurrentCompany
{
    private ?int $id = null;

    /**
     * Set the company explicitly (used by queued jobs and tests).
     */
    public function set(Company|int|null $company): void
    {
        $this->id = $company instanceof Company ? $company->id : $company;
    }

    /**
     * The current company's ID, from an explicit value or the logged-in user.
     */
    public function id(): ?int
    {
        return $this->id ?? auth()->user()?->company_id;
    }

    public function hasCompany(): bool
    {
        return $this->id() !== null;
    }
}
