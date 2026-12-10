<?php

namespace Tests\Feature;

use App\Jobs\PublishDiscordContent;
use App\Models\Announcement;
use App\Models\PatchNote;
use App\Models\Role;
use App\Models\User;
use App\Services\DiscordContentPublisher;
use App\Services\DiscordWebhookSettings;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DiscordWebhookPublishingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('app.key', 'base64:'.base64_encode(str_repeat('p', 32)));
        app()->forgetInstance('encrypter');
    }

    public function test_admin_can_store_separate_encrypted_webhooks_without_reading_them_back(): void
    {
        $this->actingAdministrator();
        $announcementUrl = 'https://discord.com/api/webhooks/123456789012345678/announcement_secret';
        $patchUrl = 'https://discord.com/api/webhooks/987654321098765432/patch_secret';

        $response = $this->putJson('/api/v1/admin/settings', $this->settings([
            'announcement_webhook_url' => $announcementUrl,
            'patch_notes_webhook_url' => $patchUrl,
        ]))->assertOk();

        $response->assertJsonPath('data.announcement_webhook_configured', true)
            ->assertJsonPath('data.patch_notes_webhook_configured', true)
            ->assertJsonMissing(['announcement_webhook_url' => $announcementUrl])
            ->assertJsonMissing(['patch_notes_webhook_url' => $patchUrl]);
        $this->assertDatabaseMissing('website_settings', ['value' => $announcementUrl]);
    }

    public function test_published_announcement_can_queue_its_discord_embed(): void
    {
        Queue::fake();
        $this->actingAdministrator();

        $this->postJson('/api/v1/admin/announcements', [
            'title' => 'Weekend Community Event', 'category' => 'events', 'excerpt' => 'Everyone is invited.',
            'content' => 'Meet us in the city this Saturday.', 'status' => 'published', 'send_to_discord' => true,
        ])->assertCreated()->assertJsonPath('data.status', 'published');

        Queue::assertPushed(PublishDiscordContent::class, fn ($job) => $job->type === 'announcement');
    }

    public function test_publishers_use_separate_webhooks_and_include_website_links(): void
    {
        $settings = app(DiscordWebhookSettings::class);
        $settings->update($this->settings());
        $settings->setWebhookUrl('announcement', 'https://discord.com/api/webhooks/123456789012345678/announcement_secret');
        $settings->setWebhookUrl('patch_notes', 'https://discord.com/api/webhooks/987654321098765432/patch_secret');
        config()->set('app.frontend_url', 'https://prestigiousrp.example');
        Http::fake(['https://discord.com/api/webhooks/*' => Http::response(['id' => 'discord-message-id'], 200)]);
        $user = User::factory()->create();
        $announcement = Announcement::query()->create(['author_id' => $user->id, 'title' => 'Official Notice', 'slug' => 'official-notice', 'category' => 'important', 'excerpt' => 'Important city news.', 'content' => 'Read the complete details.', 'status' => 'published', 'published_at' => now()]);
        $patch = PatchNote::query()->create(['author_id' => $user->id, 'version' => '2.4.0', 'title' => 'City Update', 'slug' => '2-4-0-city-update', 'summary' => 'A polished release.', 'content' => 'Added several improvements.', 'deployment_status' => 'deployed', 'published_at' => now(), 'deployed_at' => now()]);
        $publisher = app(DiscordContentPublisher::class);

        (new PublishDiscordContent('announcement', $announcement->id))->handle($publisher);
        (new PublishDiscordContent('patch_notes', $patch->id))->handle($publisher);

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/123456789012345678/announcement_secret') && $request['embeds'][0]['url'] === "https://prestigiousrp.example/announcements#announcement-{$announcement->id}" && str_contains($request['embeds'][0]['fields'][2]['value'], "#announcement-{$announcement->id}"));
        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/987654321098765432/patch_secret') && $request['embeds'][0]['url'] === "https://prestigiousrp.example/patch-notes#patch-{$patch->id}" && str_contains($request['embeds'][0]['fields'][3]['value'], "#patch-{$patch->id}"));
        $this->assertNotNull($announcement->fresh()->discord_published_at);
        $this->assertNotNull($patch->fresh()->discord_published_at);
    }

    private function actingAdministrator(): User
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::factory()->create();
        $user->roles()->attach(Role::query()->where('slug', 'administrator')->firstOrFail());
        Sanctum::actingAs($user);

        return $user;
    }

    private function settings(array $overrides = []): array
    {
        return array_merge([
            'announcement_enabled' => true, 'announcement_auto_publish' => false, 'announcement_color' => '#EC4899', 'announcement_link_label' => 'Read the full announcement',
            'patch_notes_enabled' => true, 'patch_notes_auto_publish' => false, 'patch_notes_color' => '#9333EA', 'patch_notes_link_label' => 'View complete patch notes',
            'webhook_name' => 'Prestigious City Reborn', 'avatar_url' => null, 'mention_role_id' => null,
        ], $overrides);
    }
}
