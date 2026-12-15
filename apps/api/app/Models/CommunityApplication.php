<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunityApplication extends Model
{
    protected $fillable = ['public_id', 'user_id', 'type', 'applicant_name', 'discord_name', 'answers', 'status', 'reviewed_by', 'staff_notes', 'reviewed_at'];

    protected function casts(): array
    {
        return ['answers' => 'array', 'reviewed_at' => 'datetime'];
    }
}
