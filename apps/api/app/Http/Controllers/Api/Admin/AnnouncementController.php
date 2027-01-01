<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\PublishDiscordContent;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Services\DiscordWebhookSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AnnouncementController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Announcement::query()->withTrashed()->with('author:id,name')->latest()->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $data['author_id'] = $request->user()->id;
        $data['slug'] = $data['slug'] ?? Str::slug($data['title']).'-'.Str::lower(Str::random(5));
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        $announcement = Announcement::query()->create($data);
        $this->audit($request, 'announcement.created', $announcement, null, $announcement->toArray());
        $this->dispatchDiscordIfRequested($request, $announcement);

        return response()->json(['data' => $announcement], 201);
    }

    public function update(Request $request, Announcement $announcement): JsonResponse
    {
        $before = $announcement->toArray();
        $data = $this->validated($request, $announcement);
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        $announcement->update($data);
        $this->audit($request, 'announcement.updated', $announcement, $before, $announcement->fresh()->toArray());
        $this->dispatchDiscordIfRequested($request, $announcement);

        return response()->json(['data' => $announcement->fresh()]);
    }

    public function destroy(Request $request, Announcement $announcement): JsonResponse
    {
        $before = $announcement->toArray();
        $announcement->delete();
        $this->audit($request, 'announcement.archived', $announcement, $before, null);

        return response()->json(status: 204);
    }

    public function clear(Request $request): JsonResponse
    {
        $count = Announcement::query()->count();
        Announcement::query()->delete();
        AuditLog::query()->create(['user_id' => $request->user()->id, 'action' => 'announcements.cleared', 'auditable_type' => Announcement::class, 'before' => ['count' => $count], 'after' => ['archived' => $count], 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);

        return response()->json(['message' => "Archived {$count} announcements.", 'count' => $count]);
    }

    public function sendDiscord(Request $request, Announcement $announcement): JsonResponse
    {
        abort_unless($announcement->status === 'published' && $announcement->published_at, 422, 'Publish the announcement before sending it to Discord.');
        PublishDiscordContent::dispatch('announcement', $announcement->id);
        $this->audit($request, 'announcement.discord.queued', $announcement, null, ['queued' => true]);

        return response()->json(['message' => 'Announcement queued for Discord delivery.'], 202);
    }

    private function validated(Request $request, ?Announcement $announcement = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:200', Rule::unique('announcements')->ignore($announcement)],
            'category' => ['required', Rule::in(['general', 'events', 'maintenance', 'server_updates', 'recruitment', 'important'])],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'cover_image_url' => ['nullable', 'url', 'max:2048'],
            'is_featured' => ['sometimes', 'boolean'],
            'is_pinned' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::in(['draft', 'scheduled', 'published', 'archived'])],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:published_at'],
        ]);
    }

    private function dispatchDiscordIfRequested(Request $request, Announcement $announcement): void
    {
        if ($announcement->status !== 'published' || ! $announcement->published_at) {
            return;
        }

        $auto = app(DiscordWebhookSettings::class)->get()['announcement_auto_publish'];
        if ($request->boolean('send_to_discord') || ($auto && ! $announcement->discord_published_at)) {
            PublishDiscordContent::dispatch('announcement', $announcement->id);
        }
    }

    private function audit(Request $request, string $action, Announcement $announcement, ?array $before, ?array $after): void
    {
        AuditLog::query()->create(['user_id' => $request->user()->id, 'action' => $action, 'auditable_type' => Announcement::class, 'auditable_id' => $announcement->id, 'before' => $before, 'after' => $after, 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);
    }
}
