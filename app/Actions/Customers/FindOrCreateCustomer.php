<?php

namespace App\Actions\Customers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class FindOrCreateCustomer
{
    public function handle(int $companyId, string $email, ?string $name): User
    {
        $user = User::where('email', $email)->first();

        if ($user) {
            if ($user->company_id !== $companyId) {
                throw ValidationException::withMessages([
                    'customer_email' => 'This email belongs to another DeskFlow workspace.',
                ]);
            }

            return $user;
        }

        $user = new User([
            'name' => $name ?: str($email)->before('@')->toString(),
            'email' => $email,
        ]);
        $user->company_id = $companyId;
        $user->role = UserRole::Customer;
        $user->save();

        return $user;
    }
}
