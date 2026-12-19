<?php

namespace App\Models;

use Database\Factories\DiscordAutomationRunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DiscordAutomationRun extends Model
{
    /** @use HasFactory<DiscordAutomationRunFactory> */
    use HasFactory;

    protected $fillable = ['discord_automation_rule_id', 'discord_webhook_destination_id', 'idempotency_key', 'event_key', 'status', 'discord_message_id', 'context', 'payload', 'error', 'attempts', 'scheduled_for', 'started_at', 'delivered_at', 'failed_at'];

    protected function casts(): array
    {
        return ['context' => 'array', 'payload' => 'array', 'scheduled_for' => 'datetime', 'started_at' => 'datetime', 'delivered_at' => 'datetime', 'failed_at' => 'datetime'];
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(DiscordAutomationRule::class, 'discord_automation_rule_id');
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(DiscordWebhookDestination::class, 'discord_webhook_destination_id');
    }
}
