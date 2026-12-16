<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_server_status_reports_an_explicit_unsynced_state(): void
    {
        $this->getJson('/api/v1/server/status')
            ->assertOk()
            ->assertJsonPath('data.state', 'unknown')
            ->assertJsonPath('data.is_stale', true);
    }

    public function test_admin_dashboard_requires_authentication(): void
    {
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();
    }

    public function test_authorized_content_manager_can_create_an_announcement(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $role = Role::query()->where('slug', 'content-manager')->firstOrFail();
        $user->roles()->attach($role);
        Sanctum::actingAs($user, ['admin']);

        $this->postJson('/api/v1/admin/announcements', [
            'title' => 'Scheduled Maintenance',
            'category' => 'maintenance',
            'content' => 'The city will be unavailable during the announced maintenance window.',
            'status' => 'draft',
        ])->assertCreated()->assertJsonPath('data.title', 'Scheduled Maintenance');

        $this->assertDatabaseHas('announcements', ['title' => 'Scheduled Maintenance', 'status' => 'draft']);
        $this->assertSame('announcement.created', AuditLog::query()->firstOrFail()->action);
    }

    public function test_player_role_cannot_manage_announcements(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', 'player')->firstOrFail());
        Sanctum::actingAs($user, ['admin']);

        $this->postJson('/api/v1/admin/announcements', [
            'title' => 'Unauthorized post',
            'category' => 'general',
            'content' => 'This should not be stored.',
            'status' => 'draft',
        ])->assertForbidden();
    }

    public function test_content_manager_can_edit_public_announcements_and_patch_notes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', 'content-manager')->firstOrFail());
        Sanctum::actingAs($user, ['admin']);

        $announcement = $this->postJson('/api/v1/admin/announcements', [
            'title' => 'Original announcement', 'category' => 'general', 'content' => 'Original details.', 'status' => 'published',
        ])->assertCreated()->json('data');
        $this->patchJson('/api/v1/admin/announcements/'.$announcement['id'], [
            'title' => 'Updated announcement', 'slug' => $announcement['slug'], 'category' => 'important', 'content' => 'Updated details.',
            'status' => 'published', 'published_at' => $announcement['published_at'],
        ])->assertOk()->assertJsonPath('data.title', 'Updated announcement');
        $this->getJson('/api/v1/announcements/'.$announcement['slug'])->assertOk()->assertJsonPath('data.content', 'Updated details.');

        $patch = $this->postJson('/api/v1/admin/patch-notes', [
            'version' => '3.0.0', 'title' => 'Original release', 'summary' => 'Initial summary.',
            'content' => "New\n- Original feature", 'deployment_status' => 'deployed', 'publish_now' => true,
        ])->assertCreated()->json('data');
        $this->patchJson('/api/v1/admin/patch-notes/'.$patch['id'], [
            'version' => '3.0.0', 'slug' => $patch['slug'], 'title' => 'Updated release', 'summary' => 'Updated summary.',
            'content' => "Fixed\n- Updated fix", 'deployment_status' => 'deployed', 'published_at' => $patch['published_at'],
        ])->assertOk()->assertJsonPath('data.title', 'Updated release');
        $this->getJson('/api/v1/patch-notes/'.$patch['slug'])->assertOk()->assertJsonPath('data.content', "Fixed\n- Updated fix");
    }
}
