<?php

namespace Database\Seeders;

use App\Enums\ActivityEvent;
use App\Enums\CompanyPlan;
use App\Enums\TicketStatus;
use App\Models\Activity;
use App\Models\Company;
use App\Models\Reply;
use App\Models\Tag;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketNumberGenerator;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    private const COMPANIES = [
        ['name' => 'SoleMate', 'slug' => 'solemate'],
        ['name' => 'TechNova', 'slug' => 'technova'],
        ['name' => 'GreenLeaf', 'slug' => 'greenleaf'],
    ];

    private const TAG_NAMES = ['Billing', 'Bug', 'Shipping', 'Account', 'Urgent', 'Feature request'];

    private const TICKETS_PER_COMPANY = 30;

    public function __construct(
        private TicketNumberGenerator $numbers,
    ) {}

    public function run(): void
    {
        foreach (self::COMPANIES as $data) {
            DB::transaction(fn () => $this->seedCompany($data));
        }
    }

    /**
     * @param  array{name: string, slug: string}  $data
     */
    private function seedCompany(array $data): void
    {
        // 1. Company
        $company = Company::factory()->create($data);
        $company->ticket_sequence = self::TICKETS_PER_COMPANY;
        $company->save();

        if ($company->slug === 'solemate') {
            $company->plan = CompanyPlan::Pro;
            $company->save();
        }

        // 2. People: one known owner, 10 agents, 50 customers
        User::factory()->owner()->forCompany($company)->create([
            'name' => "{$company->name} Owner",
            'email' => "owner@{$company->slug}.test",
        ]);

        $agents = User::factory()->count(10)->agent()->forCompany($company)->create();
        $customers = User::factory()->count(50)->customer()->forCompany($company)->create();

        // 3. Tags for this company
        $tags = collect(self::TAG_NAMES)->map(fn (string $name) => Tag::factory()->create([
            'company_id' => $company->id,
            'name' => $name,
        ]));

        // 4. Tickets
        $this->createTickets($company, $agents, $customers);

        // 5. Replies, tags and activities for every ticket
        $company->tickets()->each(function (Ticket $ticket) use ($agents, $tags) {
            $this->seedTicketDetails($ticket, $agents, $tags);
        });
    }

    /**
     * @param  Collection<int, User>  $agents
     * @param  Collection<int, User>  $customers
     */
    private function createTickets(Company $company, Collection $agents, Collection $customers): void
    {
        Ticket::factory()
            ->count(self::TICKETS_PER_COMPANY)
            ->state(new Sequence(function (Sequence $sequence) use ($company, $agents, $customers) {
                $status = fake()->randomElement([
                    TicketStatus::Open, TicketStatus::Open, TicketStatus::Open,
                    TicketStatus::Pending,
                    TicketStatus::Resolved,
                    TicketStatus::Closed, TicketStatus::Closed,
                ]);

                $isFinished = $status->isFinished();

                return [
                    'company_id' => $company->id,
                    'customer_id' => $customers->random()->id,
                    'assignee_id' => fake()->boolean(80) ? $agents->random()->id : null,
                    'number' => $this->numbers->generate($company->slug, $sequence->index + 1),
                    'status' => $status,
                    'resolved_at' => $isFinished ? now() : null,
                ];
            }))
            ->create();
    }

    /**
     * @param  Collection<int, User>  $agents
     * @param  Collection<int, Tag>  $tags
     */
    private function seedTicketDetails(Ticket $ticket, Collection $agents, Collection $tags): void
    {
        // Ticket opened
        $this->logActivity($ticket, ActivityEvent::Created, 'opened the ticket',
            $ticket->customer_id, $ticket->created_at);

        // Ticket assigned (by the system)
        if ($ticket->assignee_id) {
            $this->logActivity($ticket, ActivityEvent::Assigned, 'assigned the ticket',
                null, $ticket->created_at->copy()->addMinutes(10));
        }

        // Replies: alternate agent → customer → agent ...
        $replyCount = fake()->numberBetween(0, 4);

        for ($i = 0; $i < $replyCount; $i++) {
            $isAgentTurn = $i % 2 === 0;
            $authorId = $isAgentTurn
                ? ($ticket->assignee_id ?? $agents->random()->id)
                : $ticket->customer_id;

            $reply = Reply::factory()->create([
                'company_id' => $ticket->company_id,
                'ticket_id' => $ticket->id,
                'user_id' => $authorId,
                'created_at' => $ticket->created_at->copy()->addHours($i + 1),
                'updated_at' => $ticket->created_at->copy()->addHours($i + 1),
            ]);

            $this->logActivity($reply, ActivityEvent::Replied, 'replied',
                $reply->user_id, $reply->created_at);
        }

        // Tags: 0 to 2 per ticket
        $ticketTags = $tags->random(fake()->numberBetween(0, 2));

        if ($ticketTags->isNotEmpty()) {
            $ticket->tags()->attach($ticketTags->pluck('id'));

            $this->logActivity($ticket, ActivityEvent::Tagged, 'added tags',
                $ticket->assignee_id, $ticket->created_at->copy()->addMinutes(15),
                ['tags' => $ticketTags->pluck('name')->join(', ')]);
        }

        // Status change for finished tickets
        if ($ticket->status->isFinished()) {
            $this->logActivity($ticket, ActivityEvent::StatusChanged, 'changed the status',
                $ticket->assignee_id, $ticket->created_at->copy()->addDay(),
                ['from' => TicketStatus::Open->value, 'to' => $ticket->status->value]);
        }
    }

    /**
     * Create one activity on a ticket or reply.
     *
     * @param  array<string, string>  $properties
     */
    private function logActivity(
        Ticket|Reply $subject,
        ActivityEvent $event,
        string $description,
        ?int $userId,
        CarbonInterface $at,
        array $properties = [],
    ): void {
        $activity = new Activity([
            'event' => $event,
            'description' => $description,
            'properties' => $properties ?: null,
        ]);

        // Protected fields are set directly, not mass-assigned
        $activity->company_id = $subject->company_id;
        $activity->user_id = $userId;
        $activity->created_at = $at;
        $activity->updated_at = $at;

        // Sets subject_type ("ticket" or "reply", via the morph map) and subject_id
        $activity->subject()->associate($subject);

        $activity->save();
    }
}
