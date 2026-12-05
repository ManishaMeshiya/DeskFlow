<?php

namespace Database\Factories;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $createdAt = fake()->dateTimeBetween('-3 months');

        return [
            'company_id' => Company::factory(),
            'customer_id' => User::factory()->customer(),
            'subject' => fake()->sentence(6),
            'body' => fake()->paragraphs(2, true),
            'status' => TicketStatus::Open,
            'priority' => fake()->randomElement(TicketPriority::cases()),
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ];
    }

    public function open(): static
    {
        return $this->state(fn () => ['status' => TicketStatus::Open, 'resolved_at' => null]);
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => TicketStatus::Pending]);
    }

    public function resolved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TicketStatus::Resolved,
            'resolved_at' => now(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'status' => TicketStatus::Closed,
            'resolved_at' => now(),
        ]);
    }

    public function highPriority(): static
    {
        return $this->state(fn () => ['priority' => TicketPriority::High]);
    }

    public function unassigned(): static
    {
        return $this->state(fn () => ['assignee_id' => null]);
    }

    public function assignedTo(User $agent): static
    {
        return $this->state(fn () => ['assignee_id' => $agent->id]);
    }
}
