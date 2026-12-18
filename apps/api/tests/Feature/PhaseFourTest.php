<?php

namespace Tests\Feature;

use App\Jobs\SendDiscordNotification;
use App\Models\Character;
use App\Models\LinkedAccount;
use App\Models\StaffMember;
use App\Models\Streamer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PhaseFourTest extends TestCase
{
    use RefreshDatabase;

    public function test_discord_oauth_links_a_verified_account_without_storing_the_access_token(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('services.discord.client_id', 'client-id');
        config()->set('services.discord.client_secret', 'client-secret');
        config()->set('services.discord.redirect_uri', 'http://localhost:3000/api/auth/discord/callback');
        config()->set('services.discord.guild_id', 'guild-1');
        config()->set('services.discord.require_guild_membership', true);
        config()->set('services.discord.role_map', ['role-1' => 'moderator']);
        config()->set('integrations.fivem.identifier_pepper', 'identifier-pepper');
        $existingUser = User::factory()->create();
        $existingUser->playerProfile()->create(['display_name' => 'R2 Citizen', 'avatar_url' => 'https://profiles.example-r2.com/citizen.webp']);
        Character::query()->create([
            'user_id' => $existingUser->id,
            'external_ref_hash' => hash_hmac('sha256', 'char:citizen-one', 'identifier-pepper'),
            'discord_ref_hash' => hash_hmac('sha256', 'discord:123456789', 'identifier-pepper'),
        ]);
        Http::fake([
            'discord.com/api/oauth2/token' => Http::response(['access_token' => 'temporary-access-token'], 200),
            'discord.com/api/v10/users/@me' => Http::response(['id' => '123456789', 'username' => 'citizen', 'global_name' => 'Citizen One', 'avatar' => 'avatarhash'], 200),
            'discord.com/api/v10/users/@me/guilds/guild-1/member' => Http::response(['roles' => ['role-1']], 200),
        ]);

        $authorizationUrl = $this->getJson('/api/v1/auth/discord/redirect')->assertOk()->json('data.authorization_url');
        parse_str(parse_url($authorizationUrl, PHP_URL_QUERY), $query);

        $this->postJson('/api/v1/auth/discord/callback', ['code' => 'valid-code', 'state' => $query['state']])
            ->assertOk()
            ->assertJsonStructure(['data' => ['user', 'token']]);

        $this->assertDatabaseHas('linked_accounts', ['provider' => 'discord', 'provider_user_id' => '123456789']);
        $linked = LinkedAccount::query()->firstOrFail();
        $this->assertSame($existingUser->id, $linked->user_id);
        $this->assertTrue($linked->user->hasRole('moderator'));
        $this->assertSame('https://profiles.example-r2.com/citizen.webp', $linked->user->playerProfile->avatar_url);
        $metadata = json_encode($linked->metadata);
        $this->assertStringNotContainsString('temporary-access-token', $metadata);
        $this->assertStringNotContainsString('cdn.discordapp.com', $metadata);
    }

    public function test_authorized_staff_can_create_an_admin_session_with_discord(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('services.discord.client_id', 'client-id');
        config()->set('services.discord.client_secret', 'client-secret');
        config()->set('services.discord.admin_redirect_uri', 'http://localhost:3000/api/admin/auth/discord/callback');
        config()->set('services.discord.guild_id', 'guild-1');
        config()->set('services.discord.require_guild_membership', true);
        config()->set('services.discord.role_map', ['staff-role' => 'content-manager']);
        config()->set('integrations.fivem.identifier_pepper', 'identifier-pepper');
        Http::fake([
            'discord.com/api/oauth2/token' => Http::response(['access_token' => 'temporary-admin-token'], 200),
            'discord.com/api/v10/users/@me' => Http::response(['id' => 'staff-123', 'username' => 'staff-member', 'global_name' => 'Staff Member'], 200),
            'discord.com/api/v10/users/@me/guilds/guild-1/member' => Http::response(['roles' => ['staff-role']], 200),
        ]);

        $authorizationUrl = $this->getJson('/api/v1/auth/discord/redirect?purpose=admin')->assertOk()->json('data.authorization_url');
        parse_str(parse_url($authorizationUrl, PHP_URL_QUERY), $query);
        $this->assertSame('http://localhost:3000/api/admin/auth/discord/callback', $query['redirect_uri']);

        $response = $this->postJson('/api/v1/auth/discord/callback', ['code' => 'valid-code', 'state' => $query['state']])
            ->assertOk()
            ->assertJsonPath('data.purpose', 'admin')
            ->assertJsonPath('data.can_access_admin', true);

        $this->withToken($response->json('data.token'))->getJson('/api/v1/admin/dashboard')->assertOk();
    }

    public function test_discord_admin_login_rejects_non_staff_members(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('services.discord.client_id', 'client-id');
        config()->set('services.discord.client_secret', 'client-secret');
        config()->set('services.discord.admin_redirect_uri', 'http://localhost:3000/api/admin/auth/discord/callback');
        config()->set('services.discord.guild_id', 'guild-1');
        config()->set('services.discord.require_guild_membership', true);
        config()->set('services.discord.role_map', ['citizen-role' => 'citizen']);
        config()->set('integrations.fivem.identifier_pepper', 'identifier-pepper');
        Http::fake([
            'discord.com/api/oauth2/token' => Http::response(['access_token' => 'temporary-player-token'], 200),
            'discord.com/api/v10/users/@me' => Http::response(['id' => 'citizen-123', 'username' => 'citizen-member', 'global_name' => 'Citizen Member'], 200),
            'discord.com/api/v10/users/@me/guilds/guild-1/member' => Http::response(['roles' => ['citizen-role']], 200),
        ]);

        $authorizationUrl = $this->getJson('/api/v1/auth/discord/redirect?purpose=admin')->assertOk()->json('data.authorization_url');
        parse_str(parse_url($authorizationUrl, PHP_URL_QUERY), $query);

        $this->postJson('/api/v1/auth/discord/callback', ['code' => 'valid-code', 'state' => $query['state']])
            ->assertForbidden()
            ->assertJsonPath('message', 'Your Discord roles do not grant administration access.');
    }

    public function test_scheduled_discord_sync_discovers_fivem_members_without_website_sign_in(): void
    {
        $this->seed(DatabaseSeeder::class);
        config()->set('services.discord.bot_token', 'bot-token');
        config()->set('services.discord.guild_id', 'guild-1');
        config()->set('integrations.fivem.identifier_pepper', 'identifier-pepper');
        config()->set('services.discord.role_map', [
            'citizen-role' => 'citizen',
            'platinum-role' => 'platinum-tier',
        ]);
        $character = Character::query()->create([
            'external_ref_hash' => hash('sha256', 'member-character'),
            'discord_ref_hash' => hash_hmac('sha256', 'discord:member-123', 'identifier-pepper'),
            'first_name' => 'Role',
            'last_name' => 'Citizen',
            'avatar_url' => 'https://example.com/character.webp',
            'is_public' => true,
        ]);
        Http::fake([
            'discord.com/api/v10/guilds/guild-1/members*' => Http::response([[
                'user' => ['id' => 'member-123', 'username' => 'role-citizen', 'global_name' => 'Role Citizen'],
                'roles' => ['citizen-role', 'platinum-role'],
            ]], 200),
        ]);

        $this->artisan('discord:sync-roles')->assertSuccessful();

        $linked = LinkedAccount::query()->where('provider_user_id', 'member-123')->firstOrFail();
        $user = $linked->user;
        $this->assertSame($user->id, $character->fresh()->user_id);
        $this->assertTrue($user->fresh()->hasRole('citizen'));
        $this->assertTrue($user->fresh()->hasRole('platinum-tier'));
        $this->assertSame('fivem', $linked->metadata['discovered_via']);
        $this->assertNotNull($linked->metadata['roles_synced_at'] ?? null);
        $this->assertSame('Role Citizen', $user->playerProfile->display_name);
        $this->getJson('/api/v1/players/'.$character->id)
            ->assertOk()
            ->assertJsonFragment(['slug' => 'citizen'])
            ->assertJsonFragment(['slug' => 'platinum-tier']);
    }

    public function test_player_can_create_and_reply_to_their_private_support_ticket(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user, ['player']);

        $ticketId = $this->postJson('/api/v1/support-tickets', [
            'category' => 'bug_report',
            'subject' => 'Vehicle disappears after parking',
            'description' => 'My vehicle disappears after I park it in the public garage.',
        ])->assertCreated()->json('data.id');

        $this->postJson("/api/v1/support-tickets/{$ticketId}/messages", ['message' => 'This happened again after the restart.'])->assertCreated();
        $this->getJson("/api/v1/support-tickets/{$ticketId}")->assertOk()->assertJsonCount(2, 'data.messages');
        Queue::assertPushed(SendDiscordNotification::class);
    }

    public function test_other_players_cannot_read_a_private_ticket(): void
    {
        Queue::fake();
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['player']);
        $ticketId = $this->postJson('/api/v1/support-tickets', [
            'category' => 'general', 'subject' => 'Private support request', 'description' => 'This private request belongs only to its original account.',
        ])->assertCreated()->json('data.id');

        Sanctum::actingAs(User::factory()->create(), ['player']);
        $this->getJson("/api/v1/support-tickets/{$ticketId}")->assertNotFound();
    }

    public function test_public_staff_and_streamer_directories_only_show_approved_entries(): void
    {
        StaffMember::query()->create(['display_name' => 'Public Staff', 'position' => 'Moderator', 'department' => 'moderation', 'is_public' => true]);
        StaffMember::query()->create(['display_name' => 'Hidden Staff', 'position' => 'Administrator', 'department' => 'administration', 'is_public' => false]);
        Streamer::query()->create(['name' => 'Public Streamer', 'platform' => 'Twitch', 'channel_url' => 'https://example.com/live', 'is_public' => true]);

        $this->getJson('/api/v1/staff')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.display_name', 'Public Staff');
        $this->getJson('/api/v1/streamers')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Public Streamer');
    }
}
