<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DonationPackage extends Model
{
    use SoftDeletes;

    protected $fillable = ['name', 'slug', 'category', 'description', 'image_url', 'price_cents', 'currency', 'included_benefits', 'terms', 'slot_limit', 'slots_fulfilled', 'status', 'sort_order'];

    protected function casts(): array
    {
        return ['included_benefits' => 'array', 'price_cents' => 'integer', 'slot_limit' => 'integer', 'slots_fulfilled' => 'integer'];
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }
}
