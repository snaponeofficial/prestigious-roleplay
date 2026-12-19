<?php

namespace App\Console\Commands;

use App\Models\CommunityEvent;
use App\Models\DiscordAutomationRule;
use App\Models\ServerStatus;
use App\Services\DiscordAutomationEngine;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('discord:process-automations')]
#[Description('Queue due Discord automations and detect confirmed server downtime.')]
class ProcessDiscordAutomations extends Command
{
    public function handle(DiscordAutomationEngine $engine): int
    {
        $timezone = (string) config('discord_automations.timezone', 'Asia/Manila');
        $now = now($timezone);

        DiscordAutomationRule::query()
            ->where('is_enabled', true)
            ->where('trigger_type', 'scheduled')
            ->where(fn ($query) => $query->whereNull('next_run_at')->orWhere('next_run_at', '<=', now()))
            ->each(function (DiscordAutomationRule $rule) use ($engine, $now): void {
                $slot = ($rule->next_run_at ?? $now)->format('Y-m-d-H-i');
                $engine->trigger($rule->event_key, [], 'schedule:'.$rule->id.':'.$slot);
                $rule->update(['next_run_at' => $engine->nextRun($rule, $now)]);
            });

        $server = ServerStatus::query()->latest('last_heartbeat_at')->first();
        $confirmation = max(1, (int) config('discord_automations.offline_confirm_minutes', 3));
        if ($server && in_array($server->state, ['online', 'offline'], true) && $server->last_heartbeat_at?->lte(now()->subMinutes($confirmation))) {
            if ($server->state === 'online') {
                $server->update(['state' => 'offline', 'players_online' => 0, 'metadata' => [...($server->metadata ?? []), 'offline_confirmed_at' => now()->toIso8601String()]]);
            }
            $engine->trigger('server_offline', ['server_status' => 'offline', 'players' => 0], 'offline:'.$server->id.':'.$server->last_heartbeat_at->timestamp);
        }

        CommunityEvent::query()->where('status', 'published')->whereBetween('starts_at', [now(), now()->addDay()->addMinutes(2)])
            ->each(function (CommunityEvent $event) use ($engine): void {
                foreach ([1440, 60] as $minutes) {
                    if (abs(now()->diffInMinutes($event->starts_at, false) - $minutes) <= 2) {
                        $engine->trigger('event_reminder', [
                            'event_name' => $event->title,
                            'event_time' => $event->starts_at->timezone((string) config('discord_automations.timezone'))->format('F j, g:i A'),
                        ], 'event:'.$event->id.':'.$minutes);
                    }
                }
            });

        $this->components->info('Discord automations processed.');

        return self::SUCCESS;
    }
}
