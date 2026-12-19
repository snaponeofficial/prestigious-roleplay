<?php

namespace App\Services;

use App\Jobs\DeliverDiscordAutomation;
use App\Models\Character;
use App\Models\DiscordAutomationRule;
use App\Models\DiscordAutomationRun;
use App\Models\ServerStatus;
use App\Models\WebsiteSetting;
use Illuminate\Support\Carbon;

class DiscordAutomationEngine
{
    public function trigger(string $eventKey, array $extraContext = [], ?string $occurrenceKey = null): int
    {
        if ($this->isPaused()) {
            return 0;
        }

        $server = ServerStatus::query()->latest('last_heartbeat_at')->first();
        $context = [...$this->context($server), ...$extraContext];
        $dispatched = 0;
        DiscordAutomationRule::query()->where('is_enabled', true)->where('event_key', $eventKey)->with(['destinations' => fn ($query) => $query->where('is_enabled', true)])->get()->each(function (DiscordAutomationRule $rule) use ($context, $occurrenceKey, &$dispatched) {
            if (! $this->conditionsMatch($rule, $context)) {
                return;
            }
            foreach ($rule->destinations as $destination) {
                $status = $this->suppressionReason($rule, $destination->id, $context);
                $idempotencyKey = hash('sha256', implode(':', [$rule->id, $destination->id, $occurrenceKey ?? now()->format('Y-m-d-H-i')]));
                $run = DiscordAutomationRun::query()->firstOrCreate(
                    ['idempotency_key' => $idempotencyKey],
                    ['discord_automation_rule_id' => $rule->id, 'discord_webhook_destination_id' => $destination->id, 'event_key' => $rule->event_key, 'status' => $status ? 'suppressed' : 'queued', 'context' => $context, 'error' => $status, 'scheduled_for' => now()],
                );
                if (! $run->wasRecentlyCreated || $status) {
                    continue;
                }
                DeliverDiscordAutomation::dispatch($run->id);
                $dispatched++;
            }
            $rule->update(['last_run_at' => now()]);
        });

        return $dispatched;
    }

    public function context(?ServerStatus $server = null): array
    {
        $server ??= ServerStatus::query()->latest('last_heartbeat_at')->first();
        $eligible = Character::query()->leaderboardEligible();
        $richest = (clone $eligible)->where('wealth', '>', 0)->orderByDesc('wealth')->first();
        $wanted = (clone $eligible)->where('wanted_points', '>', 0)->orderByDesc('wanted_points')->first();
        $active = (clone $eligible)->where('playtime_seconds', '>', 0)->orderByDesc('playtime_seconds')->first();
        $timezone = (string) config('discord_automations.timezone', 'Asia/Manila');
        $now = now($timezone);

        return [
            'server_name' => config('app.name', 'Prestigious City Reborn'),
            'server_status' => $server?->state ?? 'unknown',
            'players' => (int) ($server?->players_online ?? 0),
            'max_players' => (int) ($server?->max_players ?? 64),
            'restart_minutes' => $server?->next_restart_at ? max(0, (int) now()->diffInMinutes($server->next_restart_at, false)) : 0,
            'richest_player' => $this->characterName($richest),
            'most_wanted_player' => $this->characterName($wanted),
            'most_active_player' => $this->characterName($active),
            'peak_players' => (int) ($server?->peak_players_24h ?? 0),
            'website_url' => config('discord_automations.website_url'),
            'connect_url' => config('discord_automations.connect_url'),
            'discord_url' => config('discord_automations.discord_url'),
            'date' => $now->format('F j, Y'),
            'time' => $now->format('g:i A'),
            'is_restarting' => (bool) ($server?->metadata['restarting'] ?? false),
        ];
    }

    public function nextRun(DiscordAutomationRule $rule, ?Carbon $from = null): ?Carbon
    {
        if ($rule->trigger_type !== 'scheduled' || ! $rule->schedule_time || ! $rule->schedule_frequency) {
            return null;
        }
        $from ??= now((string) config('discord_automations.timezone', 'Asia/Manila'));
        [$hour, $minute] = array_map('intval', explode(':', $rule->schedule_time));
        $candidate = $from->copy()->setTime($hour, $minute);
        if ($rule->schedule_frequency === 'weekly') {
            $days = $rule->schedule_days ?: [1];
            for ($offset = 0; $offset <= 7; $offset++) {
                $day = $from->copy()->addDays($offset)->setTime($hour, $minute);
                if (in_array($day->dayOfWeekIso, $days, true) && $day->isAfter($from)) {
                    return $day;
                }
            }
        }

        return $candidate->isAfter($from) ? $candidate : $candidate->addDay();
    }

    private function suppressionReason(DiscordAutomationRule $rule, int $destinationId, array $context): ?string
    {
        $now = now((string) config('discord_automations.timezone', 'Asia/Manila'));
        if ($this->inQuietHours($rule, $now)) {
            return 'Quiet hours are active.';
        }
        if (in_array($rule->event_key, ['low_population', 'happy_hour', 'bonus_rewards'], true) && ($context['server_status'] !== 'online' || $context['is_restarting'])) {
            return 'Promotional messages are suppressed while the server is offline or restarting.';
        }
        $lastDestinationRun = DiscordAutomationRun::query()->where('discord_webhook_destination_id', $destinationId)->where('status', 'success')->latest('delivered_at')->first();
        $cooldown = max($rule->cooldown_seconds, (int) ($rule->destinations->firstWhere('id', $destinationId)?->cooldown_seconds ?? 0));
        if ($lastDestinationRun?->delivered_at?->gt(now()->subSeconds($cooldown))) {
            return 'Channel cooldown is active.';
        }
        if ($rule->is_routine && DiscordAutomationRun::query()->where('discord_webhook_destination_id', $destinationId)->where('status', 'success')->whereHas('rule', fn ($query) => $query->where('is_routine', true))->where('delivered_at', '>', now()->subHours(3))->exists()) {
            return 'Routine engagement is limited to one message every three hours.';
        }

        return null;
    }

    private function inQuietHours(DiscordAutomationRule $rule, Carbon $now): bool
    {
        if (! $rule->quiet_hours_start || ! $rule->quiet_hours_end) {
            return false;
        }
        $start = $now->copy()->setTimeFromTimeString($rule->quiet_hours_start);
        $end = $now->copy()->setTimeFromTimeString($rule->quiet_hours_end);

        return $start->lte($end) ? $now->between($start, $end) : $now->gte($start) || $now->lte($end);
    }

    private function characterName(?Character $character): string
    {
        return $character ? trim($character->first_name.' '.$character->last_name) : 'No ranked citizen yet';
    }

    public function isPaused(): bool
    {
        return (bool) (WebsiteSetting::query()->where('key', 'discord_automations')->first()?->value['paused'] ?? false);
    }

    private function conditionsMatch(DiscordAutomationRule $rule, array $context): bool
    {
        $conditions = $rule->conditions ?? [];
        $players = (int) ($context['players'] ?? 0);

        return (! isset($conditions['min_players']) || $players >= (int) $conditions['min_players'])
            && (! isset($conditions['max_players']) || $players <= (int) $conditions['max_players'])
            && (! isset($conditions['server_status']) || $context['server_status'] === $conditions['server_status']);
    }
}
