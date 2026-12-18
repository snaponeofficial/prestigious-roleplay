<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\LeaderboardSeason;
use App\Models\Role;
use App\Models\User;
use App\Services\LeaderboardSeasonService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaderboardSeasonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_season_uses_gains_for_kills_and_playtime_and_archives_final_results(): void
    {
        $first = $this->character('First Citizen', 100, 3600, 1000);
        $second = $this->character('Second Citizen', 90, 7200, 2000);
        $season = LeaderboardSeason::query()->create(['name' => 'January Season', 'slug' => 'january-season', 'type' => 'monthly', 'status' => 'draft', 'starts_at' => now(), 'ends_at' => now()->addMonth()]);
        $service = app(LeaderboardSeasonService::class);
        $service->activate($season);

        $first->update(['kills' => 110, 'playtime_seconds' => 10800, 'wealth' => 5000]);
        $second->update(['kills' => 95, 'playtime_seconds' => 18000, 'wealth' => 9000]);
        $service->finalize($season->fresh());

        $results = $service->categories($season->fresh());
        $this->assertSame($first->id, $results['top_killers'][0]['character_id']);
        $this->assertSame(10, $results['top_killers'][0]['value']);
        $this->assertSame($second->id, $results['most_active'][0]['character_id']);
        $this->assertSame(10800, $results['most_active'][0]['value']);
        $this->assertSame($second->id, $results['richest'][0]['character_id']);
        $this->assertDatabaseHas('leaderboard_seasons', ['id' => $season->id, 'status' => 'finalized']);
    }

    public function test_only_super_administrator_can_create_seasons(): void
    {
        $staff = User::factory()->create();
        $staff->roles()->attach(Role::query()->where('slug', 'content-manager')->firstOrFail());
        $this->actingAs($staff)->postJson('/api/v1/admin/leaderboard-seasons', [])->assertForbidden();

        $owner = User::factory()->create();
        $owner->roles()->attach(Role::query()->where('slug', 'super-administrator')->firstOrFail());
        $this->actingAs($owner)->postJson('/api/v1/admin/leaderboard-seasons', [
            'name' => 'Summer Championship', 'type' => 'seasonal', 'starts_at' => now(), 'ends_at' => now()->addMonth(), 'activate' => true,
        ])->assertCreated()->assertJsonPath('data.status', 'active');
    }

    public function test_seasons_exclude_staff_and_administrator_characters(): void
    {
        $administrator = User::factory()->create();
        $administrator->roles()->attach(Role::query()->where('slug', 'administrator')->firstOrFail());
        $adminCharacter = $this->character('Admin Player', 999, 999999, 999999999);
        $adminCharacter->update(['user_id' => $administrator->id]);

        $citizen = $this->character('Citizen Player', 10, 3600, 1000);
        $season = LeaderboardSeason::query()->create(['name' => 'Citizen Season', 'slug' => 'citizen-season', 'type' => 'monthly', 'status' => 'draft', 'starts_at' => now(), 'ends_at' => now()->addMonth()]);
        $service = app(LeaderboardSeasonService::class);
        $service->activate($season);

        $this->assertDatabaseMissing('leaderboard_season_entries', ['leaderboard_season_id' => $season->id, 'character_id' => $adminCharacter->id]);
        $this->assertDatabaseHas('leaderboard_season_entries', ['leaderboard_season_id' => $season->id, 'character_id' => $citizen->id]);
        $this->assertStringNotContainsString('Admin Player', json_encode($service->categories($season->fresh()), JSON_THROW_ON_ERROR));
    }

    private function character(string $name, int $kills, int $playtime, int $wealth): Character
    {
        [$first, $last] = explode(' ', $name, 2);

        return Character::query()->create(['external_ref_hash' => hash('sha256', $name), 'first_name' => $first, 'last_name' => $last, 'kills' => $kills, 'playtime_seconds' => $playtime, 'wealth' => $wealth, 'wanted_points' => 0, 'is_public' => true]);
    }
}
