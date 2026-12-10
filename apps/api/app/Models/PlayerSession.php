<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerSession extends Model
{
    protected $fillable = ['character_id', 'server_session_id', 'player_ref_hash', 'connected_at', 'disconnected_at', 'duration_seconds', 'metadata'];

    protected $hidden = ['player_ref_hash', 'metadata'];

    protected function casts(): array
    {
        return ['connected_at' => 'datetime', 'disconnected_at' => 'datetime', 'metadata' => 'array'];
    }

    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->whereNull('disconnected_at')
            ->where('updated_at', '>=', now()->subMinutes(max(1, (int) config('integrations.fivem.online_grace_minutes', 10))));
    }
}
