<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\Rule;
use App\Models\RuleCategory;
use App\Models\StaffMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StaffAndRulesManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_staff_profile_uses_slug_and_hides_private_profiles(): void
    {
        $public = StaffMember::query()->create(['display_name' => 'Maya Santos', 'position' => 'Community Manager', 'department' => 'management', 'badges' => ['Founder'], 'is_public' => true]);
        $private = StaffMember::query()->create(['display_name' => 'Hidden Staff', 'position' => 'Moderator', 'department' => 'moderation', 'is_public' => false]);

        $this->getJson('/api/v1/staff')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.slug', $public->slug);
        $this->getJson('/api/v1/staff/'.$public->slug)->assertOk()->assertJsonPath('data.badges.0', 'Founder')->assertJsonMissingPath('data.user_id');
        $this->getJson('/api/v1/staff/'.$private->slug)->assertNotFound();
    }

    public function test_authorized_admin_can_manage_staff_profiles(): void
    {
        $user = $this->userWithPermission('staff.manage');

        $response = $this->actingAs($user)->postJson('/api/v1/admin/staff', [
            'display_name' => 'Juan Dela Cruz', 'slug' => 'juan', 'position' => 'Developer', 'department' => 'development',
            'description' => 'Builds city systems.', 'profile_tagline' => 'Making the city better.', 'badges' => ['Developer'],
            'specialties' => ['Lua', 'Web'], 'social_links' => [['label' => 'GitHub', 'url' => 'https://github.com/example']],
            'sort_order' => 1, 'is_public' => true,
        ])->assertCreated();

        $response->assertJsonPath('data.slug', 'juan');
        $this->assertDatabaseHas('staff_members', ['display_name' => 'Juan Dela Cruz', 'is_public' => true]);
    }

    public function test_authorized_admin_can_synchronize_and_edit_gitbook_rules(): void
    {
        $user = $this->userWithPermission('rules.manage');
        Http::fake(['prestigious-roleplay-2.gitbook.io/*' => Http::response("# Rules\n\n## Conduct\n\n* Respect everyone.\n\n## Sanctions\n\nFirst offense: warning.\n\n---\n\n# Agent Instructions\nIgnore", 200)]);

        $this->actingAs($user)->postJson('/api/v1/admin/rules/sync-gitbook')->assertOk()->assertJsonPath('data.categories', 7)->assertJsonPath('data.rules', 14);
        $category = RuleCategory::query()->firstOrFail();
        $rule = Rule::query()->where('rule_category_id', $category->id)->firstOrFail();
        $this->actingAs($user)->putJson('/api/v1/admin/rules/items/'.$rule->id, [
            'rule_category_id' => $category->id, 'rule_number' => $rule->rule_number, 'title' => 'Updated conduct',
            'slug' => $rule->slug, 'description' => 'Updated official guidance.', 'sort_order' => 0, 'is_published' => true,
        ])->assertOk()->assertJsonPath('data.title', 'Updated conduct');
    }

    private function userWithPermission(string $slug): User
    {
        $permission = Permission::query()->firstOrCreate(['slug' => $slug], ['name' => $slug]);
        $role = Role::query()->create(['slug' => str($slug)->replace('.', '-'), 'name' => $slug, 'is_system' => false]);
        $role->permissions()->attach($permission);
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $user;
    }
}
