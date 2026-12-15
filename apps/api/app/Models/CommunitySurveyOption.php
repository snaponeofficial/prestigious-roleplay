<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunitySurveyOption extends Model
{
    protected $fillable = ['community_survey_id', 'label', 'sort_order'];

    public function votes(): HasMany
    {
        return $this->hasMany(CommunitySurveyVote::class);
    }
}
