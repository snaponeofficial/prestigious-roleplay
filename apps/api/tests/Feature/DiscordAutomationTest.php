<?php

namespace Tests\Feature;

use App\Jobs\DeliverDiscordAutomation;
use App\Models\DiscordAutomationRule;
use App\Models\DiscordAutomationRun;
use App\Models\DiscordWebhookDestination;
use App\Models\Permission;
use App\Models\Role;
use App\Models\ServerStatus;
use App\Models\User;
use App\Services\DiscordAutomationEngine;
use App\Services\DiscordAutomationRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DiscordAutomationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
    }

    public function test_unauthorized_users_cannot_access_the_automation_center(): void
    {
        $this->getJson('/api/v1/admin/discord/automations')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/v1/admin/discord/automations')->assertForbidden();
    }

    public function test_admin_can_store_an_encrypted_webhook_without_exposing_its_token(): void
    {
        $this->actingAsAutomationAdmin();
        $url = 'https://discord.com/api/webhooks/123456789012345678/'.str_repeat('a', 40);
        $response = $this->postJson('/api/v1/admin/discord/automations/destinations', [
            'name' => 'City updates', 'channel_label' => '#city-updates', 'webhook_url' => $url, 'is_enabled' => true, 'cooldown_seconds' => 900,
        ])->assertCreated()->assertJsonMissing(['webhook_url' => $url]);

        $id = $response->json('data.id');
        $this->assertNotSame($url, DB::table('discord_webhook_destinations')->where('id', $id)->value('webhook_url'));
        $this->getJson('/api/v1/admin/discord/automations')->assertOk()->assertDontSee(str_repeat('a', 40));
    }

    public function test_event_delivery_is_idempotent_and_queued_once(): void
    {
        Queue::fake();
        ServerStatus::query()->create(['instance_key' => 'main', 'state' => 'online', 'players_online' => 25, 'max_players' => 64, 'uptime_seconds' => 120, 'last_heartbeat_at' => now()]);
        $destination = DiscordWebhookDestination::factory()->create(['cooldown_seconds' => 0]);
        $rule = DiscordAutomationRule::factory()->create(['event_key' => 'population_milestone', 'cooldown_seconds' => 0]);
        $rule->destinations()->attach($destination);

        $engine = app(DiscordAutomationEngine::class);
        $this->assertSame(1, $engine->trigger('population_milestone', ['players' => 25], 'day:25'));
        $this->assertSame(0, $engine->trigger('population_milestone', ['players' => 25], 'day:25'));
        Queue::assertPushed(DeliverDiscordAutomation::class, 1);
        $this->assertDatabaseCount('discord_automation_runs', 1);
    }

    public function test_delivery_sanitizes_mass_mentions_and_records_success(): void
    {
        Http::fake(['discord.com/*' => Http::response(['id' => 'message-1'], 200)]);
        $destination = DiscordWebhookDestination::factory()->create(['webhook_url' => 'https://discord.com/api/webhooks/123456789/'.str_repeat('b', 40)]);
        $rule = DiscordAutomationRule::factory()->create(['message_templates' => ['Hello @everyone! {players} citizens online.']]);
        $run = DiscordAutomationRun::factory()->for($destination, 'destination')->for($rule, 'rule')->create(['context' => [...app(DiscordAutomationEngine::class)->context(), 'players' => 12]]);

        (new DeliverDiscordAutomation($run->id))->handle(app(DiscordAutomationRenderer::class));

        $this->assertDatabaseHas('discord_automation_runs', ['id' => $run->id, 'status' => 'success', 'discord_message_id' => 'message-1']);
        Http::assertSent(fn ($request) => $request['allowed_mentions'] === ['parse' => []] && ! str_contains($request['embeds'][0]['description'], '@everyone'));
    }

    public function test_random_templates_do_not_repeat_consecutively(): void
    {
        $rule = DiscordAutomationRule::factory()->create(['message_templates' => ['Template one', 'Template two', 'Template three']]);
        $renderer = app(DiscordAutomationRenderer::class);
        $context = app(DiscordAutomationEngine::class)->context();
        $first = $renderer->render($rule, $context)['embeds'][0]['description'];
        $second = $renderer->render($rule->fresh(), $context)['embeds'][0]['description'];

        $this->assertNotSame($first, $second);
    }

    public function test_signed_fivem_automation_event_is_accepted(): void
    {
        Queue::fake();
        config(['integrations.fivem.key' => 'test-key', 'integrations.fivem.secret' => 'test-secret']);
        $destination = DiscordWebhookDestination::factory()->create(['cooldown_seconds' => 0]);
        $rule = DiscordAutomationRule::factory()->create(['event_key' => 'restart_countdown', 'cooldown_seconds' => 0]);
        $rule->destinations()->attach($destination);
        $body = json_encode(['event' => 'restart_countdown', 'occurrence_id' => 'restart-123', 'restart_minutes' => 10], JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $nonce = 'nonce-automation-123';
        $signature = hash_hmac('sha256', $timestamp.'.'.$nonce.'.'.$body, 'test-secret');

        $this->call('POST', '/api/v1/integrations/fivem/automation-events', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_PCR_KEY' => 'test-key', 'HTTP_X_PCR_TIMESTAMP' => $timestamp, 'HTTP_X_PCR_NONCE' => $nonce, 'HTTP_X_PCR_SIGNATURE' => $signature,
        ], $body)->assertOk()->assertJsonPath('data.queued', 1);

        Queue::assertPushed(DeliverDiscordAutomation::class);
    }

    private function actingAsAutomationAdmin(): User
    {
        $permission = Permission::query()->where('slug', 'discord-automations.manage')->firstOrFail();
        $role = Role::query()->create(['name' => 'Automation Admin', 'slug' => 'automation-admin']);
        $role->permissions()->attach($permission);
        $user = User::factory()->create();
        $user->roles()->attach($role);
        Sanctum::actingAs($user);

        return $user;
    }
}
