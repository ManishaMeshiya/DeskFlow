<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class StoreCompanyRequest extends FormRequest
{
    private const RESERVED_SLUGS = ['admin', 'api', 'app', 'www', 'mail', 'support', 'help'];

    public function authorize(): bool
    {
        return $this->user()->company_id === null;   // can't create a second company
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'slug' => Str::slug($this->input('slug') ?: $this->input('name')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'slug' => ['required', 'alpha_dash', 'min:3', 'max:50', 'unique:companies,slug'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (in_array($this->input('slug'), self::RESERVED_SLUGS, true)) {
                    $validator->errors()->add('slug', 'This company URL is reserved. Please choose another.');
                }
            },
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.unique' => 'This company URL is already taken. Try another one.',
            'logo.max' => 'The logo must be smaller than 2 MB.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['slug' => 'company URL'];
    }
}
