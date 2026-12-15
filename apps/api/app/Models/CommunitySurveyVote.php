<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CommunitySurveyVote extends Model
{
    protected $fillable = ['community_survey_id', 'community_survey_option_id', 'user_id'];
}
