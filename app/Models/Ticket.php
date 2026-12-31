<?php

namespace App\Models;

use App\Concerns\BelongsToCompany;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Observers\TicketObserver;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[ObservedBy(TicketObserver::class)]
class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use BelongsToCompany, HasFactory, Prunable, SoftDeletes;

    protected $fillable = ['subject', 'body'];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'first_responded_at' => 'datetime',
            'sla_breached_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** @return HasMany<Reply, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(Reply::class);
    }

    /** @return HasOne<Reply, $this> */
    public function latestReply(): HasOne
    {
        return $this->hasOne(Reply::class)->latestOfMany();
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    /** @return MorphMany<Activity, $this> */
    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }

    /** @return MorphMany<Attachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /** @param  Builder<Ticket>  $query */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', TicketStatus::Open);
    }

    /** @param  Builder<Ticket>  $query */
    #[Scope]
    protected function status(Builder $query, TicketStatus $status): void
    {
        $query->where('status', $status);
    }

    /** @param  Builder<Ticket>  $query */
    #[Scope]
    protected function highPriority(Builder $query): void
    {
        $query->where('priority', TicketPriority::High);
    }

    /** @param  Builder<Ticket>  $query */
    #[Scope]
    protected function priority(Builder $query, TicketPriority $priority): void
    {
        $query->where('priority', $priority);
    }

    /** @param  Builder<Ticket>  $query */
    #[Scope]
    protected function assignedTo(Builder $query, User|int $agent): void
    {
        $query->where('assignee_id', $agent instanceof User ? $agent->id : $agent);
    }

    /** @param  Builder<Ticket>  $query */
    #[Scope]
    protected function unassigned(Builder $query): void
    {
        $query->whereNull('assignee_id');
    }

    /** @param  Builder<Ticket>  $query */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $term = trim($term);

        $query->where(function (Builder $query) use ($term) {
            $query->where('subject', 'like', "%{$term}%")
                ->orWhere('number', 'like', "%{$term}%")
                ->orWhereRelation('customer', 'name', 'like', "%{$term}%");
        });
    }

    public function prunable(): Builder
    {
        return static::onlyTrashed()->where('deleted_at', '<=', now()->subDays(90));
    }

    /** @param  Builder<Ticket>  $query */
    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        if (! $user->isStaff()) {
            $query->where('customer_id', $user->id);
        }
    }
}
