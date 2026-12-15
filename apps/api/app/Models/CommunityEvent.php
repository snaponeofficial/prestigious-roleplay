<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunityEvent extends Model
{
    protected $fillable = ['created_by', 'title', 'slug', 'category', 'description', 'venue', 'starts_at', 'ends_at', 'cover_image_url', 'registration_url', 'status', 'is_featured'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_featured' => 'boolean'];
    }
}
