<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunitySurvey extends Model
{
    protected $fillable = ['created_by', 'title', 'slug', 'description', 'status', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function options(): HasMany
    {
        return $this->hasMany(CommunitySurveyOption::class)->orderBy('sort_order');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(CommunitySurveyVote::class);
    }
}
