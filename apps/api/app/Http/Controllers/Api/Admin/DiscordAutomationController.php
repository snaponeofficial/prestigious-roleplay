<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\DeliverDiscordAutomation;
use App\Models\AuditLog;
use App\Models\DiscordAutomationRule;
use App\Models\DiscordAutomationRun;
use App\Models\DiscordWebhookDestination;
use App\Models\WebsiteSetting;
use App\Services\DiscordAutomationEngine;
use App\Services\DiscordAutomationRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DiscordAutomationController extends Controller
{
    public function index(DiscordAutomationEngine $engine): JsonResponse
    {
        $destinations = DiscordWebhookDestination::query()->withCount('rules')->orderBy('name')->get()->map(fn (DiscordWebhookDestination $destination) => [
            ...$destination->only(['id', 'name', 'channel_label', 'is_enabled', 'cooldown_seconds', 'health_status', 'last_success_at', 'last_failure_at', 'last_error', 'rules_count']),
            'webhook_configured' => true,
        ]);
        $rules = DiscordAutomationRule::query()->with('destinations:id,name')->withCount(['runs', 'runs as successful_runs_count' => fn ($query) => $query->where('status', 'success')])->orderBy('name')->get();
        $runs = DiscordAutomationRun::query()->with(['rule:id,name', 'destination:id,name'])->latest()->limit(60)->get();

        return response()->json(['data' => ['paused' => $engine->isPaused(), 'variables' => DiscordAutomationRenderer::VARIABLES, 'destinations' => $destinations, 'rules' => $rules, 'runs' => $runs, 'upcoming' => $rules->where('is_enabled', true)->whereNotNull('next_run_at')->sortBy('next_run_at')->take(10)->values(), 'summary' => ['active_rules' => $rules->where('is_enabled', true)->count(), 'successful_deliveries' => DiscordAutomationRun::query()->where('status', 'success')->count(), 'failed_deliveries' => DiscordAutomationRun::query()->where('status', 'failed')->count(), 'healthy_webhooks' => $destinations->where('health_status', 'healthy')->count()]]]);
    }

    public function storeDestination(Request $request): JsonResponse
    {
        $destination = DiscordWebhookDestination::query()->create([...$this->destinationData($request), 'created_by' => $request->user()->id]);
        $this->audit($request, 'discord.destination.created', $destination, ['name' => $destination->name]);

        return response()->json(['data' => $this->safeDestination($destination)], 201);
    }

    public function updateDestination(Request $request, DiscordWebhookDestination $destination): JsonResponse
    {
        $data = $this->destinationData($request, true);
        if (empty($data['webhook_url'])) {
            unset($data['webhook_url']);
        }
        $destination->update($data);
        $this->audit($request, 'discord.destination.updated', $destination, ['name' => $destination->name]);

        return response()->json(['data' => $this->safeDestination($destination->fresh())]);
    }

    public function destroyDestination(Request $request, DiscordWebhookDestination $destination): JsonResponse
    {
        $name = $destination->name;
        $destination->delete();
        $this->audit($request, 'discord.destination.deleted', null, ['name' => $name]);

        return response()->json(['data' => ['deleted' => true]]);
    }

    public function testDestination(Request $request, DiscordWebhookDestination $destination, DiscordAutomationEngine $engine): JsonResponse
    {
        $payload = $this->manualPayload('Webhook health check', 'Test successful from the Prestigious Discord Automation Center.', '#22C55E', $engine->context());
        $run = $this->queueManualRun($destination, 'webhook_test', $payload, 'test:'.$destination->id.':'.now()->timestamp);
        $this->audit($request, 'discord.destination.tested', $destination, ['run_id' => $run->id]);

        return response()->json(['data' => $run], 202);
    }

    public function storeRule(Request $request, DiscordAutomationEngine $engine): JsonResponse
    {
        $data = $this->ruleData($request);
        $destinationIds = $data['destination_ids'];
        unset($data['destination_ids']);
        $rule = DiscordAutomationRule::query()->create([...$data, 'created_by' => $request->user()->id]);
        $rule->destinations()->sync($destinationIds);
        $rule->update(['next_run_at' => $engine->nextRun($rule)]);
        $this->audit($request, 'discord.rule.created', $rule, $rule->only(['name', 'event_key', 'is_enabled']));

        return response()->json(['data' => $rule->load('destinations:id,name')], 201);
    }

    public function updateRule(Request $request, DiscordAutomationRule $rule, DiscordAutomationEngine $engine): JsonResponse
    {
        $data = $this->ruleData($request);
        $destinationIds = $data['destination_ids'];
        unset($data['destination_ids']);
        $rule->update($data);
        $rule->destinations()->sync($destinationIds);
        $rule->update(['next_run_at' => $engine->nextRun($rule)]);
        $this->audit($request, 'discord.rule.updated', $rule, $rule->only(['name', 'event_key', 'is_enabled']));

        return response()->json(['data' => $rule->fresh()->load('destinations:id,name')]);
    }

    public function toggleRule(Request $request, DiscordAutomationRule $rule, DiscordAutomationEngine $engine): JsonResponse
    {
        $data = $request->validate(['is_enabled' => ['required', 'boolean']]);
        $rule->update(['is_enabled' => $data['is_enabled'], 'next_run_at' => $data['is_enabled'] ? $engine->nextRun($rule) : null]);
        $this->audit($request, 'discord.rule.toggled', $rule, $data);

        return response()->json(['data' => $rule]);
    }

    public function destroyRule(Request $request, DiscordAutomationRule $rule): JsonResponse
    {
        $name = $rule->name;
        $rule->delete();
        $this->audit($request, 'discord.rule.deleted', null, ['name' => $name]);

        return response()->json(['data' => ['deleted' => true]]);
    }

    public function preview(DiscordAutomationRule $rule, DiscordAutomationRenderer $renderer, DiscordAutomationEngine $engine): JsonResponse
    {
        return response()->json(['data' => $renderer->render($rule, $engine->context(), false)]);
    }

    public function manual(Request $request, DiscordAutomationEngine $engine): JsonResponse
    {
        $data = $request->validate(['destination_ids' => ['required', 'array', 'min:1'], 'destination_ids.*' => ['integer', 'distinct', Rule::exists('discord_webhook_destinations', 'id')->where('is_enabled', true)], 'title' => ['required', 'string', 'max:256'], 'message' => ['required', 'string', 'max:4000'], 'color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'thumbnail_url' => ['nullable', 'url:http,https', 'max:2048'], 'banner_url' => ['nullable', 'url:http,https', 'max:2048']]);
        $payload = $this->manualPayload($data['title'], $data['message'], $data['color'] ?? '#EC4899', $engine->context(), $data['thumbnail_url'] ?? null, $data['banner_url'] ?? null);
        $runs = DiscordWebhookDestination::query()->whereKey($data['destination_ids'])->get()->map(fn (DiscordWebhookDestination $destination) => $this->queueManualRun($destination, 'manual_announcement', $payload, 'manual:'.$request->user()->id.':'.now()->timestamp.':'.$destination->id));
        $this->audit($request, 'discord.manual.queued', null, ['run_ids' => $runs->pluck('id')]);

        return response()->json(['data' => $runs], 202);
    }

    public function pause(Request $request): JsonResponse
    {
        $data = $request->validate(['paused' => ['required', 'boolean']]);
        WebsiteSetting::query()->updateOrCreate(['key' => 'discord_automations'], ['value' => ['paused' => $data['paused']], 'is_public' => false]);
        $this->audit($request, 'discord.automations.pause-changed', null, $data);

        return response()->json(['data' => $data]);
    }

    private function destinationData(Request $request, bool $updating = false): array
    {
        return $request->validate(['name' => ['required', 'string', 'max:120'], 'channel_label' => ['nullable', 'string', 'max:120'], 'webhook_url' => [$updating ? 'nullable' : 'required', 'url:https', 'max:2048', 'regex:#^https://(?:discord(?:app)?\.com)/api/webhooks/\d+/[A-Za-z0-9._-]+$#'], 'is_enabled' => ['required', 'boolean'], 'cooldown_seconds' => ['required', 'integer', 'min:0', 'max:86400']]);
    }

    private function ruleData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'], 'event_key' => ['required', Rule::in(['server_online', 'server_offline', 'restart_countdown', 'restart_completed', 'population_milestone', 'low_population', 'grinding_reminder', 'community_question', 'daily_leaderboards', 'weekly_recap', 'patch_note_published', 'event_reminder', 'happy_hour', 'bonus_rewards'])], 'trigger_type' => ['required', Rule::in(['event', 'scheduled', 'conditional'])], 'is_enabled' => ['required', 'boolean'], 'is_routine' => ['required', 'boolean'],
            'schedule_frequency' => ['nullable', Rule::in(['daily', 'weekly'])], 'schedule_time' => ['nullable', 'date_format:H:i'], 'schedule_days' => ['nullable', 'array', 'max:7'], 'schedule_days.*' => ['integer', 'between:1,7', 'distinct'],
            'conditions' => ['nullable', 'array'], 'conditions.min_players' => ['nullable', 'integer', 'min:0', 'max:2048'], 'conditions.max_players' => ['nullable', 'integer', 'min:0', 'max:2048'], 'conditions.server_status' => ['nullable', Rule::in(['online', 'offline', 'maintenance'])],
            'message_templates' => ['required', 'array', 'min:1', 'max:10'], 'message_templates.*' => ['required', 'string', 'max:2000'], 'embed_config' => ['nullable', 'array'], 'embed_config.title' => ['nullable', 'string', 'max:256'], 'embed_config.description' => ['nullable', 'string', 'max:4000'], 'embed_config.color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'], 'embed_config.thumbnail_url' => ['nullable', 'url:http,https', 'max:2048'], 'embed_config.banner_url' => ['nullable', 'url:http,https', 'max:2048'],
            'cooldown_seconds' => ['required', 'integer', 'min:0', 'max:604800'], 'quiet_hours_start' => ['nullable', 'date_format:H:i'], 'quiet_hours_end' => ['nullable', 'date_format:H:i'], 'mention_role_id' => ['nullable', 'regex:/^\d{15,22}$/'], 'allow_role_mentions' => ['required', 'boolean'], 'destination_ids' => ['required', 'array', 'min:1'], 'destination_ids.*' => ['integer', 'distinct', 'exists:discord_webhook_destinations,id'],
        ]);
    }

    private function safeDestination(DiscordWebhookDestination $destination): array
    {
        return [...$destination->only(['id', 'name', 'channel_label', 'is_enabled', 'cooldown_seconds', 'health_status', 'last_success_at', 'last_failure_at', 'last_error']), 'webhook_configured' => true];
    }

    private function manualPayload(string $title, string $message, string $color, array $context, ?string $thumbnail = null, ?string $banner = null): array
    {
        $safe = str_ireplace(['@everyone', '@here'], ["@\u{200B}everyone", "@\u{200B}here"], $message);
        $embed = ['title' => $title, 'description' => $safe, 'color' => hexdec(ltrim($color, '#')), 'fields' => [['name' => 'Website', 'value' => '[Open website]('.$context['website_url'].')', 'inline' => true], ['name' => 'Join the city', 'value' => '[Connect with FiveM]('.$context['connect_url'].')', 'inline' => true], ['name' => 'Community', 'value' => '[Join Discord]('.$context['discord_url'].')', 'inline' => true]], 'footer' => ['text' => 'Prestigious City Reborn'], 'timestamp' => now()->toIso8601String()];
        if ($thumbnail) {
            $embed['thumbnail'] = ['url' => $thumbnail];
        }
        if ($banner) {
            $embed['image'] = ['url' => $banner];
        }

        return ['allowed_mentions' => ['parse' => []], 'embeds' => [$embed]];
    }

    private function queueManualRun(DiscordWebhookDestination $destination, string $eventKey, array $payload, string $key): DiscordAutomationRun
    {
        $run = DiscordAutomationRun::query()->firstOrCreate(['idempotency_key' => hash('sha256', $key)], ['discord_webhook_destination_id' => $destination->id, 'event_key' => $eventKey, 'status' => 'queued', 'payload' => $payload, 'scheduled_for' => now()]);
        if ($run->wasRecentlyCreated) {
            DeliverDiscordAutomation::dispatch($run->id);
        }

        return $run;
    }

    private function audit(Request $request, string $action, mixed $model, array $after): void
    {
        AuditLog::query()->create(['user_id' => $request->user()->id, 'action' => $action, 'auditable_type' => $model ? $model::class : null, 'auditable_id' => $model?->getKey(), 'after' => $after, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
    }
}
