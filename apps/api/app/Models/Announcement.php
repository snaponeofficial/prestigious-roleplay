<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use SoftDeletes;

    protected $fillable = ['author_id', 'title', 'slug', 'category', 'excerpt', 'content', 'cover_image_url', 'is_featured', 'is_pinned', 'status', 'published_at', 'expires_at'];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'is_pinned' => 'boolean', 'published_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
