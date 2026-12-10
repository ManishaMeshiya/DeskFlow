<?php

namespace Database\Seeders;

use App\Enums\TicketStatus;
use App\Models\Company;
use App\Models\Reply;
use App\Models\Tag;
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

            $tags = collect(['Billing', 'Bug', 'Shipping', 'Account', 'Urgent', 'Feature request'])
                ->map(fn (string $name) => Tag::factory()->create([
                    'company_id' => $company->id,
                    'name' => $name,
                ]));

            // Replies and tags for each ticket
            $company->tickets()->each(function (Ticket $ticket) use ($agents, $tags) {
                $replyCount = fake()->numberBetween(0, 4);

                for ($i = 0; $i < $replyCount; $i++) {
                    $isAgent = $i % 2 === 0;

                    Reply::factory()->create([
                        'company_id' => $ticket->company_id,
                        'ticket_id' => $ticket->id,
                        'user_id' => $isAgent ? $agents->random()->id : $ticket->customer_id,
                        'created_at' => $ticket->created_at->copy()->addHours($i + 1),
                    ]);
                }

                $ticket->tags()->attach(
                    $tags->random(fake()->numberBetween(0, 2))->pluck('id')
                );
            });
        }

    }
}
