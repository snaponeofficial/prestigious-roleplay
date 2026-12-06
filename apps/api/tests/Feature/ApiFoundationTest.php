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
}
