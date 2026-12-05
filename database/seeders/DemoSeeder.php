<?php

namespace Database\Seeders;

use App\Enums\TicketStatus;
use App\Models\Company;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketNumberGenerator;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(TicketNumberGenerator $numbers): void
    {
        $companies = [
            ['name' => 'SoleMate', 'slug' => 'solemate'],
            ['name' => 'TechNova', 'slug' => 'technova'],
            ['name' => 'GreenLeaf', 'slug' => 'greenleaf'],
        ];

        foreach ($companies as $data) {
            $company = Company::factory()->create($data);

            // A known owner account you can log in with
            User::factory()->owner()->forCompany($company)->create([
                'name' => "{$company->name} Owner",
                'email' => "owner@{$company->slug}.test",
            ]);

            $agents = User::factory()->count(10)->agent()->forCompany($company)->create();
            $customers = User::factory()->count(50)->customer()->forCompany($company)->create();

            Ticket::factory()
                ->count(500)
                ->state(new Sequence(fn (Sequence $sequence) => [
                    'company_id' => $company->id,
                    'customer_id' => $customers->random()->id,
                    'assignee_id' => fake()->boolean(80) ? $agents->random()->id : null,
                    'number' => $numbers->generate($company->slug, $sequence->index + 1),
                    'status' => fake()->randomElement([
                        TicketStatus::Open, TicketStatus::Open, TicketStatus::Open,
                        TicketStatus::Pending,
                        TicketStatus::Resolved,
                        TicketStatus::Closed, TicketStatus::Closed,
                    ]),
                ]))
                ->create();
        }
    }
}
