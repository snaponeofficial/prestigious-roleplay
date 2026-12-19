<?php

namespace App\Models;

use Database\Factories\DiscordAutomationRuleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiscordAutomationRule extends Model
{
    /** @use HasFactory<DiscordAutomationRuleFactory> */
    use HasFactory;

    protected $fillable = ['created_by', 'name', 'event_key', 'trigger_type', 'is_enabled', 'is_routine', 'schedule_frequency', 'schedule_time', 'schedule_days', 'conditions', 'message_templates', 'embed_config', 'cooldown_seconds', 'quiet_hours_start', 'quiet_hours_end', 'mention_role_id', 'allow_role_mentions', 'last_template_index', 'last_run_at', 'next_run_at'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'is_routine' => 'boolean', 'schedule_days' => 'array', 'conditions' => 'array', 'message_templates' => 'array', 'embed_config' => 'array', 'allow_role_mentions' => 'boolean', 'last_run_at' => 'datetime', 'next_run_at' => 'datetime'];
    }

    public function destinations(): BelongsToMany
    {
        return $this->belongsToMany(DiscordWebhookDestination::class, 'discord_automation_rule_destination');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(DiscordAutomationRun::class);
    }
}
