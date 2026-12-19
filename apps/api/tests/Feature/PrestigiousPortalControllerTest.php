<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\PatchNote;
use App\Models\ServerStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrestigiousPortalControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_a_complete_public_city_portal_feed(): void
    {
        $this->travelTo('2026-12-19 18:00:00');
        config([
            'app.frontend_url' => 'https://prestigiousrp.example',
            'city_portal.links.website' => 'https://prestigiousrp.example',
            'city_portal.links.connect' => 'https://cfx.re/join/xmv9am',
            'city_portal.links.discord' => 'https://discord.gg/example',
        ]);
        ServerStatus::query()->create([
            'instance_key' => 'main',
            'state' => 'online',
            'players_online' => 24,
            'max_players' => 64,
            'peak_players_24h' => 38,
            'uptime_seconds' => 7200,
            'last_heartbeat_at' => now()->subMinute(),
        ]);
        $announcement = Announcement::query()->create([
            'title' => 'City meeting tonight',
            'slug' => 'city-meeting-tonight',
            'category' => 'events',
            'excerpt' => 'Meet at City Hall.',
            'content' => 'All citizens are invited to the city meeting.',
            'is_pinned' => true,
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        Announcement::query()->create([
            'title' => 'Internal draft',
            'slug' => 'internal-draft',
            'category' => 'general',
            'content' => 'This must not be public.',
            'status' => 'draft',
        ]);
        $patchNote = PatchNote::query()->create([
            'version' => '2.0.0',
            'title' => 'City upgrade',
            'slug' => 'city-upgrade',
            'summary' => 'New systems and fixes.',
            'content' => "New\n- New citizen guide\n\nFixed\n- Vehicle synchronization",
            'deployment_status' => 'deployed',
            'published_at' => now()->subMinutes(30),
            'deployed_at' => now()->subMinutes(30),
        ]);

        $response = $this->withHeader('Origin', 'https://cfx-nui-prestigious-menu')
            ->getJson('/api/v1/prestigious');

        $response
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'https://cfx-nui-prestigious-menu')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertJsonPath('data.api_version', 1)
            ->assertJsonPath('data.server.state', 'online')
            ->assertJsonPath('data.server.is_online', true)
            ->assertJsonPath('data.server.players', 24)
            ->assertJsonPath('data.server.max_players', 64)
            ->assertJsonPath('data.announcements.0.id', $announcement->id)
            ->assertJsonPath('data.announcements.0.website_url', 'https://prestigiousrp.example/announcements/city-meeting-tonight')
            ->assertJsonPath('data.patch_notes.latest.id', $patchNote->id)
            ->assertJsonPath('data.patch_notes.latest.changes.0.type', 'NEW')
            ->assertJsonPath('data.guide.source.url', 'https://prestigious-roleplay-2.gitbook.io/docs/player-guides/controls')
            ->assertJsonPath('data.guide.controls.1.key', 'F')
            ->assertJsonPath('data.guide.commands.0.command', '/report [message]')
            ->assertJsonPath('data.guide.commands.1.aliases.0', '/cls')
            ->assertJsonPath('data.guide.commands.69.requires_authorization', true)
            ->assertJsonCount(11, 'data.guide.controls')
            ->assertJsonCount(80, 'data.guide.commands')
            ->assertJsonPath('data.links.getting_started', 'https://prestigiousrp.example/getting-started')
            ->assertJsonPath('data.links.connect', 'https://cfx.re/join/xmv9am')
            ->assertJsonPath('meta.refresh_after_seconds', 30)
            ->assertJsonMissing(['slug' => 'internal-draft']);
    }

    public function test_marks_server_data_unknown_when_the_heartbeat_is_stale(): void
    {
        ServerStatus::query()->create([
            'instance_key' => 'main',
            'state' => 'online',
            'players_online' => 42,
            'max_players' => 64,
            'uptime_seconds' => 7200,
            'last_heartbeat_at' => now()->subMinutes(4),
        ]);

        $response = $this->getJson('/api/v1/prestigious');

        $response
            ->assertOk()
            ->assertJsonPath('data.server.state', 'unknown')
            ->assertJsonPath('data.server.is_online', false)
            ->assertJsonPath('data.server.is_stale', true)
            ->assertJsonPath('data.server.players', 0)
            ->assertJsonPath('data.server.uptime_seconds', 0);
    }
}
