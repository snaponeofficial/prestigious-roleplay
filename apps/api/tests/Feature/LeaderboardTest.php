<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaderboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_leaderboards_rank_only_public_characters(): void
    {
        Character::query()->create($this->character('public-rich', 'Maya', 'Santos', true, 5000000, 8, 72000));
        Character::query()->create($this->character('public-wanted', 'Andres', 'Reyes', true, 250000, 90, 36000));
        Character::query()->create($this->character('private-rich', 'Hidden', 'Citizen', false, 999999999, 999, 999999));

        $response = $this->getJson('/api/v1/leaderboards')->assertOk();

        $response->assertJsonPath('data.richest.0.character_name', 'Maya Santos');
        $response->assertJsonPath('data.richest.0.value', 5000000);
        $response->assertJsonPath('data.most_wanted.0.character_name', 'Andres Reyes');
        $response->assertJsonPath('data.most_active.0.character_name', 'Maya Santos');
        $this->assertStringNotContainsString('Hidden Citizen', $response->getContent());
        $this->assertStringNotContainsString('external_ref_hash', $response->getContent());
        $response->assertJsonMissingPath('data.richest.0.occupation');
    }

    public function test_a_leaderboard_category_can_be_disabled(): void
    {
        config()->set('leaderboards.richest_enabled', false);
        Character::query()->create($this->character('public-rich', 'Maya', 'Santos', true, 5000000, 8, 72000));

        $this->getJson('/api/v1/leaderboards')
            ->assertOk()
            ->assertJsonMissingPath('data.richest')
            ->assertJsonStructure(['data' => ['most_wanted', 'most_active']]);
    }

    public function test_staff_and_administrator_characters_are_excluded_from_all_rankings(): void
    {
        $administrator = User::factory()->create();
        $administrator->roles()->attach(Role::query()->firstOrCreate(['slug' => 'administrator'], [
            'name' => 'Administrator',
            'is_system' => true,
        ]));
        $adminCharacter = Character::query()->create($this->character('admin-player', 'Admin', 'Player', true, 999999999, 999, 999999) + [
            'user_id' => $administrator->id,
            'kills' => 999,
        ]);

        $citizen = User::factory()->create();
        $citizen->roles()->attach(Role::query()->firstOrCreate(['slug' => 'citizen'], [
            'name' => 'Citizen',
            'is_system' => true,
        ]));
        Character::query()->create($this->character('citizen-player', 'Citizen', 'Player', true, 5000000, 90, 72000) + [
            'user_id' => $citizen->id,
            'kills' => 50,
        ]);

        $response = $this->getJson('/api/v1/leaderboards')->assertOk();

        $this->assertStringNotContainsString('Admin Player', $response->getContent());
        $this->assertStringContainsString('Citizen Player', $response->getContent());
        $this->getJson('/api/v1/players/'.$adminCharacter->id)
            ->assertOk()
            ->assertJsonPath('data.ranks.playtime', null)
            ->assertJsonPath('data.ranks.kills', null);
    }

    private function character(string $reference, string $firstName, string $lastName, bool $isPublic, int $wealth, int $wanted, int $playtime): array
    {
        return [
            'external_ref_hash' => hash('sha256', $reference),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'is_public' => $isPublic,
            'wealth' => $wealth,
            'wanted_points' => $wanted,
            'playtime_seconds' => $playtime,
            'leaderboard_synced_at' => now(),
        ];
    }
}
