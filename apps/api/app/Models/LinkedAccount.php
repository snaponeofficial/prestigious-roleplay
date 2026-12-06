<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LinkedAccount extends Model
{
    protected $fillable = ['user_id', 'provider', 'provider_user_id', 'metadata', 'verified_at'];

    protected $hidden = ['provider_user_id'];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'verified_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
