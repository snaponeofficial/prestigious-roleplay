<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServerStatistic extends Model
{
    protected $fillable = ['server_status_id', 'recorded_at', 'players_online', 'max_players', 'availability_percent'];

    protected function casts(): array
    {
        return ['recorded_at' => 'datetime', 'availability_percent' => 'decimal:2'];
    }
}
