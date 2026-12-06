<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServerStatus extends Model
{
    protected $fillable = ['instance_key', 'state', 'players_online', 'max_players', 'peak_players_24h', 'uptime_seconds', 'last_restart_at', 'next_restart_at', 'last_heartbeat_at', 'version', 'metadata'];

    protected function casts(): array
    {
        return ['last_restart_at' => 'datetime', 'next_restart_at' => 'datetime', 'last_heartbeat_at' => 'datetime', 'metadata' => 'array'];
    }
}
