<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaffMember extends Model
{
    protected $fillable = ['user_id', 'display_name', 'position', 'department', 'description', 'avatar_url', 'sort_order', 'is_public'];

    protected function casts(): array
    {
        return ['is_public' => 'boolean'];
    }
}
