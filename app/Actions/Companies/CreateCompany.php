<?php

namespace App\Actions\Companies;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class CreateCompany
{
    /**
     * @param  array{name: string, slug: string}  $data
     */
    public function handle(User $owner, array $data, ?UploadedFile $logo = null): Company
    {
        $logoPath = $logo?->store('logos', 'public');

        return DB::transaction(function () use ($owner, $data, $logoPath) {
            $company = Company::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'logo_path' => $logoPath,
            ]);

            $owner->company_id = $company->id;
            $owner->role = UserRole::Owner;
            $owner->save();

            return $company;
        });
    }
}
