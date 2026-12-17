<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\CommunityMedia;
use App\Models\CommunitySurvey;
use App\Models\Permission;
use App\Models\PlayerNotification;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlayerCommunitySystemsTest extends TestCase
{
    use RefreshDatabase;

    public function test_kills_leaderboard_only_includes_public_characters(): void
    {
        Character::query()->create(['external_ref_hash' => str_repeat('a', 64), 'first_name' => 'Public', 'last_name' => 'One', 'kills' => 12, 'is_public' => true]);
        Character::query()->create(['external_ref_hash' => str_repeat('b', 64), 'first_name' => 'Private', 'last_name' => 'One', 'kills' => 99, 'is_public' => false]);

        $this->getJson('/api/v1/leaderboards')->assertOk()
            ->assertJsonCount(1, 'data.top_killers')
            ->assertJsonPath('data.top_killers.0.character_name', 'Public One')
            ->assertJsonPath('data.top_killers.0.value', 12);
    }

    public function test_player_can_control_privacy_and_submit_an_application(): void
    {
        $user = User::factory()->create();
        $character = Character::query()->create(['user_id' => $user->id, 'external_ref_hash' => str_repeat('c', 64), 'first_name' => 'Citizen', 'is_public' => true]);
        Sanctum::actingAs($user, ['player']);

        $this->patchJson("/api/v1/account/characters/{$character->id}/privacy", ['is_public' => false])->assertOk()->assertJsonPath('data.is_public', false);
        $this->postJson('/api/v1/community/applications', [
            'type' => 'police', 'applicant_name' => 'Citizen One', 'discord_name' => 'citizen',
            'answers' => ['motivation' => 'Serve the city', 'experience' => 'Five years of RP'],
        ])->assertCreated()->assertJsonPath('data.status', 'submitted');
        $this->getJson('/api/v1/community/applications')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_admin_can_publish_community_content_and_players_can_vote(): void
    {
        $permission = Permission::query()->firstOrCreate(['slug' => 'community.manage'], ['name' => 'Manage community']);
        $role = Role::query()->create(['slug' => 'community-manager', 'name' => 'Community manager']);
        $role->permissions()->attach($permission);
        $admin = User::factory()->create();
        $admin->roles()->attach($role);

        $surveyId = $this->actingAs($admin)->postJson('/api/v1/admin/community/surveys', [
            'title' => 'Next city event?', 'slug' => 'next-city-event', 'description' => 'Choose the next event.',
            'status' => 'active', 'options' => ['Car meet', 'Fight night'],
        ])->assertCreated()->json('data.id');

        $survey = CommunitySurvey::query()->with('options')->findOrFail($surveyId);
        Sanctum::actingAs(User::factory()->create(), ['player']);
        $this->postJson("/api/v1/community/surveys/{$survey->id}/vote", ['option_id' => $survey->options->first()->id])->assertOk();
        $this->getJson('/api/v1/community/surveys')->assertOk()->assertJsonPath('data.0.votes_count', 1);
    }

    public function test_player_can_submit_media_and_admin_can_approve_it(): void
    {
        $player = User::factory()->create();
        Sanctum::actingAs($player, ['player']);
        $mediaId = $this->postJson('/api/v1/community/media', [
            'title' => 'City car meet',
            'caption' => 'A community night in the city.',
            'media_type' => 'image',
            'media_url' => 'https://images.example.com/car-meet.jpg',
        ])->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');

        $this->getJson('/api/v1/community/media')->assertOk()->assertJsonCount(0, 'data');

        $permission = Permission::query()->firstOrCreate(['slug' => 'community.manage'], ['name' => 'Manage community']);
        $role = Role::query()->create(['slug' => 'media-manager', 'name' => 'Media manager']);
        $role->permissions()->attach($permission);
        $admin = User::factory()->create();
        $admin->roles()->attach($role);
        Sanctum::actingAs($admin);
        $this->patchJson("/api/v1/admin/community/media/{$mediaId}", ['status' => 'approved', 'is_featured' => true])
            ->assertOk()->assertJsonPath('data.is_featured', true);

        $this->getJson('/api/v1/community/media')->assertOk()->assertJsonPath('data.0.title', 'City car meet');
        $this->assertDatabaseHas('player_notifications', ['user_id' => $player->id, 'type' => 'gallery']);
        $this->assertSame('approved', CommunityMedia::query()->findOrFail($mediaId)->status);
    }

    public function test_player_can_read_selected_notifications(): void
    {
        $user = User::factory()->create();
        $first = $user->communityMedia()->create([
            'title' => 'Pending photo', 'media_type' => 'image', 'media_url' => 'https://images.example.com/photo.jpg', 'status' => 'pending',
        ]);
        unset($first);
        $noticeA = PlayerNotification::query()->create(['user_id' => $user->id, 'title' => 'First', 'message' => 'One']);
        $noticeB = PlayerNotification::query()->create(['user_id' => $user->id, 'title' => 'Second', 'message' => 'Two']);
        Sanctum::actingAs($user, ['player']);

        $this->postJson('/api/v1/account/notifications/read', ['notification_ids' => [$noticeA->id]])->assertOk();
        $this->assertNotNull($noticeA->fresh()->read_at);
        $this->assertNull($noticeB->fresh()->read_at);
        $this->getJson('/api/v1/account/notifications')->assertOk()->assertJsonPath('data.unread', 1);
    }
}
