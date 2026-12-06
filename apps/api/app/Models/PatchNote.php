<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PatchNote extends Model
{
    use SoftDeletes;

    protected $fillable = ['author_id', 'version', 'title', 'slug', 'summary', 'content', 'cover_image_url', 'deployment_status', 'published_at', 'deployed_at'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'deployed_at' => 'datetime'];
    }
}
