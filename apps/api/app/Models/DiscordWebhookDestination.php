<?php

namespace App\Models;

use Database\Factories\DiscordWebhookDestinationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiscordWebhookDestination extends Model
{
    /** @use HasFactory<DiscordWebhookDestinationFactory> */
    use HasFactory;

    protected $fillable = ['created_by', 'name', 'channel_label', 'webhook_url', 'is_enabled', 'cooldown_seconds', 'health_status', 'last_success_at', 'last_failure_at', 'last_error'];

    protected $hidden = ['webhook_url'];

    protected function casts(): array
    {
        return ['webhook_url' => 'encrypted', 'is_enabled' => 'boolean', 'last_success_at' => 'datetime', 'last_failure_at' => 'datetime'];
    }

    public function rules(): BelongsToMany
    {
        return $this->belongsToMany(DiscordAutomationRule::class, 'discord_automation_rule_destination');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(DiscordAutomationRun::class);
    }
}
