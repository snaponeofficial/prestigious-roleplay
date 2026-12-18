<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Character extends Model
{
    public const STAFF_ROLE_SLUGS = [
        'super-administrator',
        'management',
        'developer',
        'administrator',
        'moderator',
        'support-staff',
        'finance-staff',
        'content-manager',
    ];

    protected $fillable = ['user_id', 'external_ref_hash', 'discord_ref_hash', 'first_name', 'last_name', 'occupation', 'avatar_url', 'playtime_seconds', 'wealth', 'wanted_points', 'cash_balance', 'bank_balance', 'kills', 'deaths', 'properties', 'vehicles', 'achievements', 'leaderboard_synced_at', 'profile_synced_at', 'is_public', 'first_seen_at', 'last_active_at'];

    protected $hidden = ['external_ref_hash', 'discord_ref_hash'];

    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'properties' => 'array', 'vehicles' => 'array', 'achievements' => 'array', 'first_seen_at' => 'datetime', 'last_active_at' => 'datetime', 'leaderboard_synced_at' => 'datetime', 'profile_synced_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(PlayerSession::class);
    }

    public function scopeLeaderboardEligible(Builder $query): Builder
    {
        return $query
            ->where('is_public', true)
            ->whereDoesntHave('user.roles', fn (Builder $roles) => $roles->whereIn('slug', self::STAFF_ROLE_SLUGS));
    }
}
