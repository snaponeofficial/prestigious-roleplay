<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_super_administrator_can_create_a_staff_login_and_private_profile(): void
    {
        $owner = User::factory()->create();
        $owner->roles()->attach(Role::query()->where('slug', 'super-administrator')->firstOrFail());

        $this->actingAs($owner)->postJson('/api/v1/admin/users', [
            'name' => 'Content Staff',
            'email' => 'staff@example.com',
            'password' => 'a-secure-password',
            'role' => 'content-manager',
            'create_profile' => true,
            'position' => 'Community Publisher',
            'department' => 'support',
        ])->assertCreated()
            ->assertJsonPath('data.email', 'staff@example.com')
            ->assertJsonPath('data.roles.0.slug', 'content-manager')
            ->assertJsonPath('data.staff_member.is_public', false);

        $this->assertDatabaseHas('staff_members', ['display_name' => 'Content Staff', 'is_public' => false]);
    }

    public function test_non_super_administrator_cannot_manage_staff_logins(): void
    {
        $staff = User::factory()->create();
        $staff->roles()->attach(Role::query()->where('slug', 'content-manager')->firstOrFail());

        $this->actingAs($staff)->getJson('/api/v1/admin/users')->assertForbidden();
    }

    public function test_super_administrator_account_cannot_be_revoked(): void
    {
        $owner = User::factory()->create();
        $owner->roles()->attach(Role::query()->where('slug', 'super-administrator')->firstOrFail());
        $otherOwner = User::factory()->create();
        $otherOwner->roles()->attach(Role::query()->where('slug', 'super-administrator')->firstOrFail());

        $this->actingAs($owner)->deleteJson('/api/v1/admin/users/'.$otherOwner->id)->assertUnprocessable();
    }
}
