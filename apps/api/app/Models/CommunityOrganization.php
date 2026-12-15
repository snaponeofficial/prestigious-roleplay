<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunityOrganization extends Model
{
    protected $fillable = ['kind', 'name', 'slug', 'tagline', 'description', 'logo_url', 'cover_image_url', 'leader_name', 'contact_url', 'highlights', 'is_recruiting', 'is_public', 'sort_order'];

    protected function casts(): array
    {
        return ['highlights' => 'array', 'is_recruiting' => 'boolean', 'is_public' => 'boolean'];
    }
}
