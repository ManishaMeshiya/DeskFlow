<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Ticket;
use App\Tenancy\CurrentCompany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Ticket::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['customer_email' => Str::lower(trim((string) $this->input('customer_email')))]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $companyId = app(CurrentCompany::class)->id();

        return [
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'min:10', 'max:10000'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'tag_ids' => ['nullable', 'array', 'max:5'],
            'tag_ids.*' => ['integer', Rule::exists('tags', 'id')->where('company_id', $companyId)],
        ];
    }
}
