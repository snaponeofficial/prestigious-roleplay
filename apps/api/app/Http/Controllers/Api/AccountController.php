<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Character;
use App\Models\PlayerNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load([
            'playerProfile',
            'roles:id,name,slug',
            'linkedAccounts' => fn ($query) => $query->where('provider', 'discord'),
            'characters' => fn ($query) => $query
                ->withExists(['sessions as is_online' => fn ($session) => $session->active()])
                ->with(['sessions' => fn ($session) => $session->latest('connected_at')->limit(10)])
                ->orderByDesc('is_online')
                ->latest('last_active_at'),
        ]);

        $discord = $user->linkedAccounts->first();

        return response()->json(['data' => [
            'id' => $user->id,
            'name' => $user->name,
            'profile' => $user->playerProfile ? [
                'display_name' => $user->playerProfile->display_name,
                'avatar_url' => $user->playerProfile->avatar_url,
            ] : null,
            'discord_verified' => $user->linkedAccounts->isNotEmpty(),
            'discord' => $discord ? [
                'username' => $discord->metadata['global_name'] ?? $discord->metadata['username'] ?? null,
                'verified_at' => $discord->verified_at,
                'roles_synced_at' => $discord->metadata['roles_synced_at'] ?? null,
                'guild_role_count' => count($discord->metadata['guild_roles'] ?? []),
                'website_roles' => $user->roles->map(fn ($role) => ['name' => $role->name, 'slug' => $role->slug])->values(),
            ] : null,
            'characters' => $user->characters->map(fn (Character $character) => [
                'id' => $character->id,
                'character_name' => trim($character->first_name.' '.$character->last_name),
                'first_name' => $character->first_name,
                'last_name' => $character->last_name,
                'occupation' => $character->occupation,
                'avatar_url' => $character->avatar_url,
                'playtime_seconds' => (int) $character->playtime_seconds,
                'wealth' => $character->wealth,
                'wanted_points' => $character->wanted_points,
                'cash_balance' => $character->cash_balance,
                'bank_balance' => $character->bank_balance,
                'kills' => $character->kills,
                'deaths' => $character->deaths,
                'properties' => $character->properties,
                'vehicles' => $character->vehicles,
                'achievements' => $character->achievements,
                'is_public' => $character->is_public,
                'is_online' => (bool) $character->is_online,
                'first_seen_at' => $character->first_seen_at,
                'last_active_at' => $character->last_active_at,
                'profile_synced_at' => $character->profile_synced_at,
                'recent_sessions' => $character->sessions->map(fn ($session) => [
                    'connected_at' => $session->connected_at,
                    'disconnected_at' => $session->disconnected_at,
                    'duration_seconds' => $session->duration_seconds,
                    'is_active' => $session->disconnected_at === null && $session->updated_at->gte(now()->subMinutes(max(1, (int) config('integrations.fivem.online_grace_minutes', 10)))),
                ]),
                'ranks' => [
                    'playtime' => $this->rankFor($character, 'playtime_seconds'),
                    'kills' => $this->rankFor($character, 'kills'),
                    'wealth' => $this->rankFor($character, 'wealth'),
                ],
            ]),
            'ticket_counts' => [
                'open' => $user->supportTickets()->whereNotIn('status', ['resolved', 'closed'])->count(),
                'total' => $user->supportTickets()->count(),
            ],
            'notifications' => PlayerNotification::query()->where('user_id', $user->id)->latest()->limit(20)->get(),
            'unread_notifications' => PlayerNotification::query()->where('user_id', $user->id)->whereNull('read_at')->count(),
        ]]);
    }

    public function updatePrivacy(Request $request, Character $character): JsonResponse
    {
        abort_unless($character->user_id === $request->user()->id, 404);
        $data = $request->validate(['is_public' => ['required', 'boolean']]);
        $character->update($data);

        return response()->json(['data' => ['id' => $character->id, 'is_public' => $character->is_public]]);
    }

    public function readNotifications(Request $request): JsonResponse
    {
        $data = $request->validate(['notification_ids' => ['nullable', 'array', 'max:100'], 'notification_ids.*' => ['integer', 'distinct']]);
        PlayerNotification::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('read_at')
            ->when($data['notification_ids'] ?? null, fn ($query, $ids) => $query->whereIn('id', $ids))
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'Notifications marked as read.']);
    }

    public function notifications(Request $request): JsonResponse
    {
        $items = PlayerNotification::query()->where('user_id', $request->user()->id)->latest()->limit(40)->get();
        $unread = PlayerNotification::query()->where('user_id', $request->user()->id)->whereNull('read_at')->count();

        return response()->json(['data' => [
            'items' => $items,
            'unread' => $unread,
        ]]);
    }

    private function rankFor(Character $character, string $metric): ?array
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
