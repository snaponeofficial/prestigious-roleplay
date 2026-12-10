<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Donation extends Model
{
    protected $fillable = ['donation_package_id', 'created_by', 'donor_name', 'donor_email', 'donor_discord', 'amount_cents', 'currency', 'provider', 'provider_reference', 'status', 'paid_at', 'fulfilled_at', 'notes'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'paid_at' => 'datetime', 'fulfilled_at' => 'datetime'];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(DonationPackage::class, 'donation_package_id')->withTrashed();
    }
}
