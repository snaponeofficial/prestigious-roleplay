<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\LinkedAccount;
use App\Models\PlayerSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlayerProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_profile_exposes_only_the_public_allowlist(): void
    {
        $character = Character::query()->create($this->character('public', true));

        $response = $this->getJson('/api/v1/players/'.$character->id)->assertOk();

        $response->assertJsonPath('data.character_name', 'Cardo Dalisay');
        $response->assertJsonPath('data.kills', 18);
        $response->assertJsonPath('data.achievements.0', 'Founding Citizen');
        foreach (['occupation', 'wealth', 'wanted_points', 'cash_balance', 'bank_balance', 'properties', 'vehicles', 'external_ref_hash', 'discord_ref_hash'] as $privateField) {
            $response->assertJsonMissingPath('data.'.$privateField);
        }
    }

    public function test_private_profile_is_not_available_publicly(): void
    {
        $character = Character::query()->create($this->character('private', false));

        $this->getJson('/api/v1/players/'.$character->id)->assertNotFound();
    }

    public function test_authenticated_owner_receives_private_character_details_without_discord_id(): void
    {
        $user = User::factory()->create();
        LinkedAccount::query()->create(['user_id' => $user->id, 'provider' => 'discord', 'provider_user_id' => '123456789', 'verified_at' => now()]);
        Character::query()->create([...$this->character('owned', true), 'user_id' => $user->id]);

        $response = $this->actingAs($user)->getJson('/api/v1/account')->assertOk();

        $response->assertJsonPath('data.discord_verified', true);
        $response->assertJsonPath('data.characters.0.cash_balance', 250000);
        $response->assertJsonPath('data.characters.0.properties.0', 'Vinewood Apartment');
        $response->assertJsonMissingPath('data.linked_accounts');
        $this->assertStringNotContainsString('123456789', $response->getContent());
    }

    public function test_player_directory_prioritizes_online_characters(): void
    {
        $offline = Character::query()->create($this->character('offline', true));
        $online = Character::query()->create([...$this->character('online', true), 'first_name' => 'Online', 'last_name' => 'Citizen']);
        PlayerSession::query()->create(['character_id' => $online->id, 'server_session_id' => 'online-session', 'player_ref_hash' => hash('sha256', 'online'), 'connected_at' => now()]);

        $response = $this->getJson('/api/v1/players')->assertOk();

        $response->assertJsonPath('data.0.id', $online->id);
        $response->assertJsonPath('data.0.is_online', true);
        $response->assertJsonPath('data.1.id', $offline->id);
    }

    public function test_stale_open_session_is_not_reported_as_online(): void
    {
        config()->set('integrations.fivem.online_grace_minutes', 10);
        $character = Character::query()->create($this->character('stale', true));
        $session = PlayerSession::query()->create(['character_id' => $character->id, 'server_session_id' => 'stale-session', 'player_ref_hash' => hash('sha256', 'stale'), 'connected_at' => now()->subHour()]);
        PlayerSession::query()->whereKey($session->id)->update(['updated_at' => now()->subMinutes(11)]);

        $this->getJson('/api/v1/players/'.$character->id)
            ->assertOk()
            ->assertJsonPath('data.is_online', false);
    }

    private function character(string $reference, bool $isPublic): array
    {
        return [
            'external_ref_hash' => hash('sha256', $reference),
            'discord_ref_hash' => hash('sha256', 'discord-'.$reference),
            'first_name' => 'Cardo',
            'last_name' => 'Dalisay',
            'occupation' => 'police',
            'playtime_seconds' => 72000,
            'wealth' => 1250000,
            'wanted_points' => 42,
            'cash_balance' => 250000,
            'bank_balance' => 1000000,
            'kills' => 18,
            'deaths' => 11,
            'properties' => ['Vinewood Apartment'],
            'vehicles' => ['PR 1001'],
            'achievements' => ['Founding Citizen'],
            'is_public' => $isPublic,
            'first_seen_at' => now()->subYear(),
            'last_active_at' => now(),
            'profile_synced_at' => now(),
            'leaderboard_synced_at' => now(),
        ];
    }
}
