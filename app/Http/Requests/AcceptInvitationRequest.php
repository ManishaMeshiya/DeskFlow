<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class AcceptInvitationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // the signed middleware already proved the link is genuine
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        // A logged-in user joining with their existing account needs no fields
        if ($this->user() !== null) {
            return [];
        }

        return [
            'name' => ['required', 'string', 'max:100'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }
}
