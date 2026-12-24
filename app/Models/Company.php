<?php

namespace App\Models;

use App\Enums\CompanyPlan;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    protected $fillable = ['name', 'slug', 'logo_path'];

    protected $hidden = ['slack_webhook_url'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'plan' => CompanyPlan::class,
            'slack_webhook_url' => 'encrypted',
        ];
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** @return HasMany<Tag, $this> */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    /** @return HasManyThrough<Reply, Ticket, $this> */
    public function replies(): HasManyThrough
    {
        return $this->hasManyThrough(Reply::class, Ticket::class);
    }

    /** @return HasMany<Invitation, $this> */
    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }
}
