<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Character;
use App\Models\DonationPackage;
use App\Models\LeaderboardSeason;
use App\Models\PatchNote;
use App\Models\RuleCategory;
use App\Models\ServerStatistic;
use App\Models\ServerStatus;
use App\Models\StaffMember;
use App\Models\Streamer;
use App\Services\LeaderboardSeasonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicContentController extends Controller
{
    private const PUBLIC_COMMUNITY_ROLES = ['citizen', 'donator', 'bronze-tier', 'gold-tier', 'platinum-tier', 'business-owner'];

    public function serverStatus(): JsonResponse
    {
        $status = ServerStatus::query()->latest('last_heartbeat_at')->first();

        if (! $status) {
            return response()->json(['data' => ['state' => 'unknown', 'is_stale' => true, 'message' => 'Server synchronization has not been configured.']]);
        }

        $status->setAttribute('is_stale', ! $status->last_heartbeat_at || $status->last_heartbeat_at->lt(now()->subMinutes(3)));

        return response()->json(['data' => $status]);
    }

    public function announcements(): JsonResponse
    {
        $items = Announcement::query()->with('author:id,name')->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now())->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))->orderByDesc('is_pinned')->orderByDesc('published_at')->paginate(12);

        return response()->json($items);
    }

    public function announcement(Announcement $announcement): JsonResponse
    {
        abort_unless($announcement->status === 'published' && $announcement->published_at && $announcement->published_at->lte(now()) && (! $announcement->expires_at || $announcement->expires_at->gt(now())), 404);
        $announcement->load('author:id,name');

        return response()->json(['data' => $announcement]);
    }

    public function serverStatistics(Request $request): JsonResponse
    {
        $range = $request->validate(['range' => ['nullable', 'in:24h,7d,30d,90d']])['range'] ?? '24h';
        $since = match ($range) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            '90d' => now()->subDays(90),
            default => now()->subDay(),
        };
        $statistics = ServerStatistic::query()->where('recorded_at', '>=', $since)->orderBy('recorded_at')->get(['recorded_at', 'players_online', 'max_players', 'availability_percent']);

        return response()->json(['data' => $statistics, 'meta' => ['range' => $range]]);
    }

    public function players(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'occupation' => ['nullable', 'string', 'max:100'],
            'online' => ['nullable', 'boolean'],
        ]);
        $query = Character::query()->where('is_public', true)->withExists(['sessions as is_online' => fn ($query) => $query->active()]);
        $query->when($filters['search'] ?? null, fn ($query, $search) => $query->where(fn ($nested) => $nested->where('first_name', 'like', "%{$search}%")->orWhere('last_name', 'like', "%{$search}%")));
        $query->when($filters['occupation'] ?? null, fn ($query, $occupation) => $query->where('occupation', $occupation));
        if (array_key_exists('online', $filters)) {
            $filters['online']
                ? $query->whereHas('sessions', fn ($session) => $session->active())
                : $query->whereDoesntHave('sessions', fn ($session) => $session->active());
        }

        return response()->json($query->orderByDesc('is_online')->latest('last_active_at')->paginate(24)->through(fn (Character $character) => [
            'id' => $character->id,
            'character_name' => trim($character->first_name.' '.$character->last_name),
            'occupation' => $character->occupation,
            'avatar_url' => $character->avatar_url,
            'playtime_seconds' => $character->playtime_seconds,
            'is_online' => $character->is_online,
            'last_active_at' => $character->last_active_at,
        ]));
    }

    public function playerProfile(Character $character): JsonResponse
    {
        abort_unless($character->is_public, 404);
        $character->loadExists(['sessions as is_online' => fn ($query) => $query->active()]);
        $character->load(['user.roles' => fn ($query) => $query->whereIn('slug', self::PUBLIC_COMMUNITY_ROLES)]);

        return response()->json(['data' => [
            'id' => $character->id,
            'character_name' => trim($character->first_name.' '.$character->last_name),
            'avatar_url' => $character->avatar_url,
            'playtime_seconds' => (int) $character->playtime_seconds,
            'kills' => $character->kills,
            'deaths' => $character->deaths,
            'achievements' => $character->achievements ?? [],
            'is_online' => (bool) $character->is_online,
            'first_seen_at' => $character->first_seen_at,
            'last_active_at' => $character->last_active_at,
            'profile_synced_at' => $character->profile_synced_at,
            'community_badges' => $character->user?->roles->map(fn ($role) => ['name' => $role->name, 'slug' => $role->slug])->values() ?? [],
            'ranks' => [
                'playtime' => $this->publicRankFor($character, 'playtime_seconds'),
                'kills' => $this->publicRankFor($character, 'kills'),
            ],
        ]]);
    }

    public function leaderboards(Request $request, LeaderboardSeasonService $seasons): JsonResponse
    {
        $limit = max(3, min(50, (int) config('leaderboards.limit', 10)));
        if ($slug = $request->string('season')->trim()->value()) {
            $season = LeaderboardSeason::query()->where('slug', $slug)->whereIn('status', ['active', 'finalized', 'archived'])->firstOrFail();

            return response()->json(['data' => $seasons->categories($season, $limit), 'meta' => ['limit' => $limit, 'season' => $season, 'last_synchronized_at' => Character::query()->leaderboardEligible()->max('leaderboard_synced_at'), 'privacy' => 'Only public citizen characters are ranked; staff and administrators are excluded.']]);
        }
        $categories = [];

        if (config('leaderboards.richest_enabled')) {
            $categories['richest'] = $this->leaderboard('wealth', $limit);
        }
        if (config('leaderboards.most_wanted_enabled')) {
            $categories['most_wanted'] = $this->leaderboard('wanted_points', $limit);
        }
        if (config('leaderboards.most_active_enabled')) {
            $categories['most_active'] = $this->leaderboard('playtime_seconds', $limit);
        }
        if (config('leaderboards.kills_enabled')) {
            $categories['top_killers'] = $this->leaderboard('kills', $limit);
        }

        return response()->json([
            'data' => $categories,
            'meta' => [
                'limit' => $limit,
                'last_synchronized_at' => Character::query()->leaderboardEligible()->max('leaderboard_synced_at'),
                'privacy' => 'Only public citizen characters are ranked; staff and administrators are excluded.',
            ],
        ]);
    }

    public function leaderboardSeasons(): JsonResponse
    {
        return response()->json(['data' => LeaderboardSeason::query()->whereIn('status', ['active', 'finalized', 'archived'])->latest('starts_at')->get()]);
    }

    public function hallOfPrestige(): JsonResponse
    {
        return response()->json(['data' => LeaderboardSeason::query()->whereIn('status', ['finalized', 'archived'])->with(['entries' => fn ($query) => $query->where('rank', '<=', 3)->whereHas('character', fn ($character) => $character->leaderboardEligible())->with('character:id,user_id,first_name,last_name,avatar_url,is_public')])->latest('finalized_at')->get()]);
    }

    public function patchNotes(): JsonResponse
    {
        return response()->json(PatchNote::query()->whereNotNull('published_at')->where('published_at', '<=', now())->latest('published_at')->paginate(12));
    }

    public function patchNote(PatchNote $patchNote): JsonResponse
    {
        abort_unless($patchNote->published_at && $patchNote->published_at->lte(now()), 404);
        $patchNote->load('author:id,name');

        return response()->json(['data' => $patchNote]);
    }

    public function rules(): JsonResponse
    {
        $categories = RuleCategory::query()->where('is_published', true)->with(['rules' => fn ($query) => $query->where('is_published', true)])->orderBy('sort_order')->get();

        return response()->json(['data' => $categories]);
    }

    public function staff(): JsonResponse
    {
        return response()->json(['data' => StaffMember::query()->where('is_public', true)->whereNotNull('slug')->orderBy('department')->orderBy('sort_order')->get(['id', 'display_name', 'slug', 'position', 'department', 'description', 'profile_tagline', 'avatar_url', 'badges', 'specialties'])]);
    }

    public function staffProfile(StaffMember $staffMember): JsonResponse
    {
        abort_unless($staffMember->is_public && $staffMember->slug, 404);

        return response()->json(['data' => $staffMember->only(['id', 'display_name', 'slug', 'position', 'department', 'description', 'profile_tagline', 'avatar_url', 'cover_image_url', 'location', 'staff_since', 'badges', 'specialties', 'social_links'])]);
    }

    public function streamers(): JsonResponse
    {
        return response()->json(['data' => Streamer::query()->where('is_public', true)->orderByDesc('is_featured')->orderByDesc('is_live')->get()]);
    }

    public function donationPackages(): JsonResponse
    {
        $packages = DonationPackage::query()
            ->where('status', 'active')
            ->where(fn ($query) => $query->whereNull('slot_limit')->orWhereColumn('slots_fulfilled', '<', 'slot_limit'))
            ->orderBy('sort_order')
            ->orderBy('price_cents')
            ->get(['id', 'name', 'slug', 'category', 'description', 'image_url', 'price_cents', 'currency', 'included_benefits', 'terms', 'slot_limit', 'slots_fulfilled']);

        return response()->json(['data' => $packages, 'meta' => ['donator_discord_invite_url' => config('services.donator_discord.invite_url')]]);
    }

    public function characterAvatar(string $filename): BinaryFileResponse
    {
        $path = 'character-avatars/'.$filename;
        abort_unless(Storage::disk('public')->exists($path), 404);

        return response()->file(Storage::disk('public')->path($path), [
            'Cache-Control' => 'public, max-age=86400, stale-while-revalidate=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function leaderboard(string $metric, int $limit): array
    {
        return Character::query()
            ->leaderboardEligible()
            ->whereNotNull($metric)
            ->where($metric, '>', 0)
            ->orderByDesc($metric)
            ->orderBy('id')
            ->limit($limit)
            ->get(['id', 'first_name', 'last_name', 'avatar_url', $metric, 'leaderboard_synced_at'])
            ->values()
            ->map(fn (Character $character, int $index) => [
                'rank' => $index + 1,
                'character_id' => $character->id,
                'character_name' => trim($character->first_name.' '.$character->last_name),
                'avatar_url' => $character->avatar_url,
                'value' => (int) $character->{$metric},
                'synchronized_at' => $character->leaderboard_synced_at,
            ])->all();
    }

    private function publicRankFor(Character $character, string $metric): ?array
    {
        if ($character->{$metric} === null || ! Character::query()->leaderboardEligible()->whereKey($character)->exists()) {
            return null;
        }

        $query = Character::query()->leaderboardEligible()->whereNotNull($metric);

        return [
            'position' => (clone $query)->where($metric, '>', $character->{$metric})->count() + 1,
            'total' => $query->count(),
        ];
    }
}
