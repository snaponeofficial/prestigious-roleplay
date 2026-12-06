<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Streamer extends Model
{
    protected $fillable = ['name', 'platform', 'channel_url', 'avatar_url', 'description', 'is_featured', 'is_live', 'is_public', 'live_checked_at'];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'is_live' => 'boolean', 'is_public' => 'boolean', 'live_checked_at' => 'datetime'];
    }
}
