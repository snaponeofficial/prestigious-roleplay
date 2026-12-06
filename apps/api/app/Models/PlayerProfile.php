<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlayerProfile extends Model
{
    protected $fillable = ['user_id', 'display_name', 'avatar_url', 'first_joined_at', 'last_active_at', 'total_playtime_seconds', 'public_profile'];

    protected function casts(): array
    {
        return ['first_joined_at' => 'datetime', 'last_active_at' => 'datetime', 'public_profile' => 'boolean'];
    }
}
