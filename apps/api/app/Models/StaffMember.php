<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class StaffMember extends Model
{
    protected $fillable = ['user_id', 'display_name', 'slug', 'position', 'department', 'description', 'profile_tagline', 'avatar_url', 'cover_image_url', 'location', 'staff_since', 'badges', 'specialties', 'social_links', 'sort_order', 'is_public'];

    protected function casts(): array
    {
        return ['is_public' => 'boolean', 'staff_since' => 'date', 'badges' => 'array', 'specialties' => 'array', 'social_links' => 'array'];
    }

    protected static function booted(): void
    {
        static::creating(function (StaffMember $staff): void {
            if ($staff->slug) {
                return;
            }
            $base = Str::slug($staff->display_name) ?: 'staff';
            $slug = $base;
            $suffix = 2;
            while (static::query()->where('slug', $slug)->exists()) {
                $slug = $base.'-'.$suffix++;
            }
            $staff->slug = $slug;
        });
    }
}
