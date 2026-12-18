<?php

namespace App\Models;

use App\Concerns\BelongsToCompany;
use App\Enums\ActivityEvent;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Activity extends Model
{
    use BelongsToCompany, MassPrunable;

    protected $fillable = ['event', 'description', 'properties'];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    /** @return MorphTo<Model, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function causer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @param  array<string, string>  $properties
     */
    public static function record(
        Ticket|Reply $subject,
        ActivityEvent $event,
        string $description,
        array $properties = [],
    ): self {
        $activity = new self([
            'event' => $event,
            'description' => $description,
            'properties' => $properties ?: null,
        ]);

        $activity->company_id = $subject->company_id;
        $activity->user_id = auth()->id();   // null for system actions, jobs and console commands
        $activity->subject()->associate($subject);
        $activity->save();

        return $activity;
    }

    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<=', now()->subYear());
    }
}
