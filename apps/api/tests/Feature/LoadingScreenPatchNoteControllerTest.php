<?php

namespace Tests\Feature;

use App\Models\PatchNote;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoadingScreenPatchNoteControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_published_patch_notes_in_loading_screen_format(): void
    {
        $this->travelTo('2026-12-19 12:00:00');
        config(['app.frontend_url' => 'https://prestigiousrp.example']);
        $older = $this->createPatchNote([
            'version' => '1.0.0',
            'slug' => 'version-1-0-0',
            'published_at' => now()->subDay(),
        ]);
        $latest = $this->createPatchNote([
            'version' => '1.1.0',
            'slug' => 'version-1-1-0',
            'title' => 'City systems update',
            'content' => "New\n- Loading-screen patch notes\n\nFixed\n- Garage synchronization",
            'published_at' => now()->subHour(),
        ]);
        $this->createPatchNote([
            'version' => '1.2.0',
            'slug' => 'future-version',
            'published_at' => now()->addHour(),
        ]);
        $this->createPatchNote([
            'version' => '1.3.0',
            'slug' => 'draft-version',
            'published_at' => null,
        ]);

        $response = $this->withHeader('Origin', 'https://cfx-nui-prestigious-loading-screen')
            ->getJson('/api/v1/loading-screen/patch-notes?limit=2');

        $response
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'https://cfx-nui-prestigious-loading-screen')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertJsonCount(2, 'data.releases')
            ->assertJsonPath('data.latest.id', $latest->id)
            ->assertJsonPath('data.latest.version', '1.1.0')
            ->assertJsonPath('data.latest.website_url', 'https://prestigiousrp.example/patch-notes/version-1-1-0')
            ->assertJsonPath('data.latest.changes.0.type', 'NEW')
            ->assertJsonPath('data.latest.changes.0.text', 'Loading-screen patch notes')
            ->assertJsonPath('data.latest.changes.1.type', 'FIXED')
            ->assertJsonPath('data.latest.changes.1.text', 'Garage synchronization')
            ->assertJsonPath('data.releases.1.id', $older->id)
            ->assertJsonPath('meta.count', 2)
            ->assertJsonPath('meta.refresh_after_seconds', 60)
            ->assertJsonMissing(['slug' => 'future-version'])
            ->assertJsonMissing(['slug' => 'draft-version']);
    }

    public function test_returns_an_empty_loading_screen_payload_when_no_patch_notes_are_published(): void
    {
        $response = $this->getJson('/api/v1/loading-screen/patch-notes');

        $response
            ->assertOk()
            ->assertJsonPath('data.latest', null)
            ->assertJsonCount(0, 'data.releases')
            ->assertJsonPath('meta.count', 0);
    }

    public function test_returns_422_when_the_release_limit_is_outside_the_supported_range(): void
    {
        $response = $this->getJson('/api/v1/loading-screen/patch-notes?limit=11');

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('limit');
    }

    private function createPatchNote(array $attributes = []): PatchNote
    {
        return PatchNote::query()->create(array_merge([
            'version' => '0.1.0',
            'title' => 'Test release',
            'slug' => 'test-release-'.uniqid(),
            'summary' => 'A release prepared for the city.',
            'content' => "Improved\n- General city performance",
            'deployment_status' => 'deployed',
            'published_at' => now(),
            'deployed_at' => now(),
        ], $attributes));
    }
}
