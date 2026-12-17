<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityMedia extends Model
{
    protected $fillable = ['user_id', 'reviewed_by', 'title', 'caption', 'media_type', 'media_url', 'thumbnail_url', 'status', 'is_featured', 'reviewed_at'];

    protected function casts(): array
    {
        return ['is_featured' => 'boolean', 'reviewed_at' => 'datetime'];
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
