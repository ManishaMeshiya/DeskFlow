<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Ticket;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketIndexRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Ticket::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'assignee' => [
                'nullable',
                Rule::in(['me', 'unassigned', ...$this->agentIds()]),
            ],
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    /** @return list<string> */
    private function agentIds(): array
    {
        return $this->user()->company->users()
            ->where('role', UserRole::Agent)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }
}
