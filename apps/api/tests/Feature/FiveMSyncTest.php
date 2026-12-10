<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\LinkedAccount;
use App\Models\PlayerSession;
use App\Models\ServerStatistic;
use App\Models\ServerStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FiveMSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('integrations.fivem.key', 'test-key');
        config()->set('integrations.fivem.secret', 'test-secret');
        config()->set('integrations.fivem.identifier_pepper', 'identifier-pepper');
    }

    public function test_signed_heartbeat_updates_status_and_records_statistics(): void
    {
        $payload = ['instance_key' => 'main', 'state' => 'online', 'players_online' => 24, 'max_players' => 128, 'uptime_seconds' => 3600, 'version' => '1.0.0'];

        $this->signedPost('/api/v1/integrations/fivem/heartbeat', $payload)
            ->assertOk()
            ->assertJsonPath('data.accepted', true);

        $this->assertDatabaseHas('server_statuses', ['instance_key' => 'main', 'players_online' => 24]);
        $this->assertSame(1, ServerStatistic::query()->count());
    }

    public function test_replayed_nonce_is_rejected(): void
    {
        $payload = ['instance_key' => 'main', 'state' => 'online', 'players_online' => 0, 'max_players' => 128, 'uptime_seconds' => 1];
        $nonce = 'fixed-replay-nonce-123';

        $this->signedPost('/api/v1/integrations/fivem/heartbeat', $payload, $nonce)->assertOk();
        $this->signedPost('/api/v1/integrations/fivem/heartbeat', $payload, $nonce)->assertUnauthorized();
    }

    public function test_player_identifiers_are_hashed_and_never_stored_raw(): void
    {
        $payload = ['events' => [[
            'event' => 'character_selected',
            'session_id' => 'session-123',
            'player_ref' => 'license:private-player-identifier',
            'discord_ref' => 'discord:123456789',
            'character_ref' => 'char:private-character-identifier',
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'occupation' => 'mechanic',
            'avatar_url' => 'https://profiles.example-r2.com/citizen.webp',
            'wealth' => 1250000,
            'wanted_points' => 42,
            'cash_balance' => 250000,
            'bank_balance' => 1000000,
            'kills' => 18,
            'deaths' => 11,
            'properties' => ['Vinewood Apartment'],
            'vehicles' => ['PR 1001'],
            'achievements' => ['Founding Citizen'],
            'occurred_at' => now()->toIso8601String(),
        ]]];

        $this->signedPost('/api/v1/integrations/fivem/player-events', $payload)->assertOk()->assertJsonPath('data.accepted', 1);

        $character = Character::query()->firstOrFail();
        $session = PlayerSession::query()->firstOrFail();
        $this->assertSame(64, strlen($character->getRawOriginal('external_ref_hash')));
        $this->assertSame(64, strlen($character->getRawOriginal('discord_ref_hash')));
        $this->assertSame('https://profiles.example-r2.com/citizen.webp', $character->avatar_url);
        $this->assertSame(1250000, $character->wealth);
        $this->assertSame(42, $character->wanted_points);
        $this->assertSame(250000, $character->cash_balance);
        $this->assertSame(1000000, $character->bank_balance);
        $this->assertSame(18, $character->kills);
        $this->assertSame(11, $character->deaths);
        $this->assertSame(['Vinewood Apartment'], $character->properties);
        $this->assertSame(['PR 1001'], $character->vehicles);
        $this->assertSame(['Founding Citizen'], $character->achievements);
        $this->assertNotNull($character->profile_synced_at);
        $this->assertTrue($character->is_public);
        $this->assertNotNull($character->leaderboard_synced_at);
        $this->assertSame(64, strlen($session->getRawOriginal('player_ref_hash')));
        $this->assertDatabaseMissing('characters', ['external_ref_hash' => 'char:private-character-identifier']);
        $this->assertDatabaseMissing('characters', ['discord_ref_hash' => 'discord:123456789']);
    }

    public function test_public_status_reflects_a_recent_heartbeat(): void
    {
        ServerStatus::query()->create(['instance_key' => 'main', 'state' => 'online', 'players_online' => 10, 'max_players' => 128, 'last_heartbeat_at' => now()]);

        $this->getJson('/api/v1/server/status')->assertOk()->assertJsonPath('data.state', 'online')->assertJsonPath('data.is_stale', false);
    }

    public function test_zero_player_heartbeat_closes_orphaned_sessions(): void
    {
        $character = Character::query()->create([
            'external_ref_hash' => hash('sha256', 'orphaned-character'),
            'first_name' => 'Orphaned',
            'last_name' => 'Citizen',
            'is_public' => true,
        ]);
        $session = PlayerSession::query()->create([
            'character_id' => $character->id,
            'server_session_id' => 'orphaned-session',
            'player_ref_hash' => hash('sha256', 'orphaned-player'),
            'connected_at' => now()->subMinutes(5),
        ]);

        $this->signedPost('/api/v1/integrations/fivem/heartbeat', [
            'instance_key' => 'main',
            'state' => 'online',
            'players_online' => 0,
            'max_players' => 128,
            'uptime_seconds' => 60,
        ])->assertOk();

        $this->assertNotNull($session->fresh()->disconnected_at);
    }

    public function test_signed_standalone_combat_deltas_persist_kills_and_deaths(): void
    {
        $occurredAt = now()->toIso8601String();
        $base = [
            'session_id' => 'combat-session',
            'player_ref' => 'license:combat-player',
            'character_ref' => 'char:combat-character',
            'occurred_at' => $occurredAt,
        ];

        $this->signedPost('/api/v1/integrations/fivem/player-events', ['events' => [[
            ...$base,
            'event' => 'combat_stat',
            'kills_delta' => 1,
            'deaths_delta' => 0,
        ], [
            ...$base,
            'event' => 'combat_stat',
            'kills_delta' => 0,
            'deaths_delta' => 1,
        ]]])->assertOk()->assertJsonPath('data.accepted', 2);

        $character = Character::query()->firstOrFail();
        $this->assertSame(1, $character->kills);
        $this->assertSame(1, $character->deaths);
    }

    public function test_character_is_automatically_linked_to_a_verified_discord_account(): void
    {
        $user = User::factory()->create();
        LinkedAccount::query()->create([
            'user_id' => $user->id,
            'provider' => 'discord',
            'provider_user_id' => '123456789',
            'verified_at' => now(),
        ]);
        $payload = ['events' => [[
            'event' => 'character_selected',
            'session_id' => 'automatic-link-session',
            'player_ref' => 'license:automatic-link-player',
            'discord_ref' => 'discord:123456789',
            'character_ref' => 'char:automatic-link-character',
            'avatar_url' => 'https://profiles.example-r2.com/automatic.webp',
            'occurred_at' => now()->toIso8601String(),
        ]]];

        $this->signedPost('/api/v1/integrations/fivem/player-events', $payload)->assertOk();

        $this->assertSame($user->id, Character::query()->firstOrFail()->user_id);
        $this->assertSame('https://profiles.example-r2.com/automatic.webp', $user->fresh()->playerProfile->avatar_url);
    }

    public function test_signed_ped_headshot_becomes_the_character_avatar(): void
    {
        Storage::fake('public');
        $characterRef = 'char:avatar-character';
        $this->signedPost('/api/v1/integrations/fivem/player-events', ['events' => [[
            'event' => 'character_selected', 'session_id' => 'avatar-session', 'player_ref' => 'license:avatar-player',
            'character_ref' => $characterRef, 'occurred_at' => now()->toIso8601String(),
        ]]])->assertOk();
        $image = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

        $response = $this->signedPost('/api/v1/integrations/fivem/avatar', ['player_ref' => 'license:avatar-player', 'character_ref' => $characterRef, 'image_data' => $image])->assertOk();

        $character = Character::query()->firstOrFail();
        $this->assertSame($response->json('data.avatar_url'), $character->avatar_url);
        $filename = basename($character->avatar_url);
        Storage::disk('public')->assertExists('character-avatars/'.$filename);
        $this->get('/api/v1/character-avatars/'.$filename)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    private function signedPost(string $uri, array $payload, ?string $nonce = null)
    {
        $timestamp = (string) now()->timestamp;
        $nonce ??= 'nonce-'.bin2hex(random_bytes(12));
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = hash_hmac('sha256', $timestamp.'.'.$nonce.'.'.$body, 'test-secret');

        return $this->withHeaders([
            'X-PCR-Key' => 'test-key',
            'X-PCR-Timestamp' => $timestamp,
            'X-PCR-Nonce' => $nonce,
            'X-PCR-Signature' => $signature,
        ])->postJson($uri, $payload);
    }
}
