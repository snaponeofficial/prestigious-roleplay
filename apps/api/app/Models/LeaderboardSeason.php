<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaderboardSeason extends Model
{
    protected $fillable = ['name', 'slug', 'type', 'status', 'starts_at', 'ends_at', 'finalized_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'finalized_at' => 'datetime'];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LeaderboardSeasonEntry::class);
    }
}
