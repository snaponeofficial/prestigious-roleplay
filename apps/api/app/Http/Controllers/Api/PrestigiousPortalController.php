<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\ServerStatus;
use App\Support\PatchNoteFeed;
use Illuminate\Http\JsonResponse;

class PrestigiousPortalController extends Controller
{
    public function __invoke(PatchNoteFeed $patchNotes): JsonResponse
    {
        $websiteUrl = rtrim((string) config('city_portal.links.website'), '/');
        $serverStatus = ServerStatus::query()->latest('last_heartbeat_at')->first();
        $isStale = ! $serverStatus?->last_heartbeat_at || $serverStatus->last_heartbeat_at->lt(now()->subMinutes(3));
        $announcements = Announcement::query()
            ->where('status', 'published')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->limit(5)
            ->get(['id', 'title', 'slug', 'category', 'excerpt', 'content', 'cover_image_url', 'is_pinned', 'published_at'])
            ->map(fn (Announcement $announcement): array => [
                'id' => $announcement->id,
                'title' => $announcement->title,
                'category' => $announcement->category,
                'excerpt' => $announcement->excerpt,
                'content' => $announcement->content,
                'cover_image_url' => $announcement->cover_image_url,
                'is_pinned' => $announcement->is_pinned,
                'published_at' => $announcement->published_at?->toIso8601String(),
                'website_url' => $websiteUrl.'/announcements/'.$announcement->slug,
            ])
            ->values();
        $releases = $patchNotes->latest(5);
        $links = [
            ...config('city_portal.links'),
            'getting_started' => $websiteUrl.'/getting-started',
            'announcements' => $websiteUrl.'/announcements',
            'patch_notes' => $websiteUrl.'/patch-notes',
            'rules' => $websiteUrl.'/rules',
            'support' => $websiteUrl.'/support',
        ];

        return response()->json([
            'data' => [
                'api_version' => 1,
                'server' => [
                    'name' => config('city_portal.server_name'),
                    'state' => $isStale ? 'unknown' : ($serverStatus?->state ?? 'unknown'),
                    'is_online' => ! $isStale && $serverStatus?->state === 'online',
                    'is_stale' => $isStale,
                    'players' => $isStale ? 0 : (int) ($serverStatus?->players_online ?? 0),
                    'max_players' => (int) ($serverStatus?->max_players ?? 0),
                    'peak_players_24h' => (int) ($serverStatus?->peak_players_24h ?? 0),
                    'uptime_seconds' => $isStale ? 0 : (int) ($serverStatus?->uptime_seconds ?? 0),
                    'next_restart_at' => $serverStatus?->next_restart_at?->toIso8601String(),
                    'last_synchronized_at' => $serverStatus?->last_heartbeat_at?->toIso8601String(),
                ],
                'quick_actions' => [
                    ['id' => 'connect', 'label' => 'Connect to the city', 'url' => $links['connect']],
                    ['id' => 'getting_started', 'label' => 'New player guide', 'url' => $links['getting_started']],
                    ['id' => 'rules', 'label' => 'Roleplay rules', 'url' => $links['rules']],
                    ['id' => 'support', 'label' => 'Get support', 'url' => $links['support']],
                    ['id' => 'discord', 'label' => 'Join Discord', 'url' => $links['discord']],
                ],
                'announcements' => $announcements,
                'patch_notes' => [
                    'latest' => $releases->first(),
                    'releases' => $releases,
                ],
                'guide' => [
                    'source' => config('city_portal.guide_source'),
                    'onboarding' => config('city_portal.onboarding'),
                    'controls' => config('city_portal.controls'),
                    'commands' => config('city_portal.commands'),
                    'notices' => config('city_portal.notices'),
                    'emergency' => config('city_portal.emergency'),
                    'troubleshooting' => config('city_portal.troubleshooting'),
                ],
                'links' => $links,
            ],
            'meta' => [
                'generated_at' => now()->toIso8601String(),
                'refresh_after_seconds' => 30,
                'timezone' => config('app.timezone'),
                'privacy' => 'This feed contains public city information only.',
            ],
        ])->withHeaders([
            'Cache-Control' => 'public, max-age=30, stale-while-revalidate=120',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
