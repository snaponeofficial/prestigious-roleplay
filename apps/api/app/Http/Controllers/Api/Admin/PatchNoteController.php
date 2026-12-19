<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\PublishDiscordContent;
use App\Models\AuditLog;
use App\Models\PatchNote;
use App\Services\DiscordAutomationEngine;
use App\Services\DiscordWebhookSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PatchNoteController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(PatchNote::query()->withTrashed()->with('author:id,name')->latest()->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $data['author_id'] = $request->user()->id;
        $data['slug'] = $data['slug'] ?? Str::slug($data['version'].'-'.$data['title']).'-'.Str::lower(Str::random(5));
        if ($request->boolean('publish_now') && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        if ($data['deployment_status'] === 'deployed' && empty($data['deployed_at'])) {
            $data['deployed_at'] = now();
        }
        $patchNote = PatchNote::query()->create($data);
        $this->audit($request, 'patch-note.created', $patchNote, null, $patchNote->toArray());
        $this->dispatchDiscordIfRequested($request, $patchNote);

        return response()->json(['data' => $patchNote], 201);
    }

    public function update(Request $request, PatchNote $patchNote): JsonResponse
    {
        $before = $patchNote->toArray();
        $data = $this->validated($request, $patchNote);
        if ($request->boolean('publish_now') && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        if ($data['deployment_status'] === 'deployed' && empty($data['deployed_at'])) {
            $data['deployed_at'] = now();
        }
        $patchNote->update($data);
        $this->audit($request, 'patch-note.updated', $patchNote, $before, $patchNote->fresh()->toArray());
        $this->dispatchDiscordIfRequested($request, $patchNote);

        return response()->json(['data' => $patchNote->fresh()]);
    }

    public function destroy(Request $request, PatchNote $patchNote): JsonResponse
    {
        $before = $patchNote->toArray();
        $patchNote->delete();
        $this->audit($request, 'patch-note.archived', $patchNote, $before, null);

        return response()->json(status: 204);
    }

    public function sendDiscord(Request $request, PatchNote $patchNote): JsonResponse
    {
        abort_unless($patchNote->published_at, 422, 'Publish the patch note before sending it to Discord.');
        PublishDiscordContent::dispatch('patch_notes', $patchNote->id);
        $this->audit($request, 'patch-note.discord.queued', $patchNote, null, ['queued' => true]);

        return response()->json(['message' => 'Patch note queued for Discord delivery.'], 202);
    }

    private function validated(Request $request, ?PatchNote $patchNote = null): array
    {
        return $request->validate([
            'version' => ['required', 'string', 'max:60', Rule::unique('patch_notes')->ignore($patchNote)],
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:220', Rule::unique('patch_notes')->ignore($patchNote)],
            'summary' => ['required', 'string', 'max:500'],
            'content' => ['required', 'string', 'max:50000'],
            'cover_image_url' => ['nullable', 'url:http,https', 'max:2048'],
            'deployment_status' => ['required', Rule::in(['draft', 'upcoming', 'scheduled', 'next_restart', 'deployed'])],
            'published_at' => ['nullable', 'date'],
            'deployed_at' => ['nullable', 'date'],
        ]);
    }

    private function dispatchDiscordIfRequested(Request $request, PatchNote $patchNote): void
    {
        if (! $patchNote->published_at) {
            return;
        }

        $auto = app(DiscordWebhookSettings::class)->get()['patch_notes_auto_publish'];
        if ($request->boolean('send_to_discord') || ($auto && ! $patchNote->discord_published_at)) {
            PublishDiscordContent::dispatch('patch_notes', $patchNote->id);
        }
        app(DiscordAutomationEngine::class)->trigger('patch_note_published', [
            'patch_title' => $patchNote->title,
            'patch_version' => $patchNote->version,
        ], 'patch:'.$patchNote->id.':'.$patchNote->published_at->timestamp);
    }

    private function audit(Request $request, string $action, PatchNote $patchNote, ?array $before, ?array $after): void
    {
        AuditLog::query()->create(['user_id' => $request->user()->id, 'action' => $action, 'auditable_type' => PatchNote::class, 'auditable_id' => $patchNote->id, 'before' => $before, 'after' => $after, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
    }
}
