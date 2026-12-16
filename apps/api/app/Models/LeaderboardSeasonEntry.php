<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaderboardSeasonEntry extends Model
{
    protected $fillable = ['leaderboard_season_id', 'character_id', 'metric', 'baseline_value', 'final_value', 'score', 'rank'];

    public function season(): BelongsTo
    {
        return $this->belongsTo(LeaderboardSeason::class, 'leaderboard_season_id');
    }

    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }
}
