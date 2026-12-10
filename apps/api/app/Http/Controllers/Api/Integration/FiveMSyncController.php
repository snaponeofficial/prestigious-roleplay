<?php

namespace App\Http\Controllers\Api\Integration;

use App\Http\Controllers\Controller;
use App\Models\Character;
use App\Models\LinkedAccount;
use App\Models\PlayerSession;
use App\Models\ServerStatistic;
use App\Models\ServerStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class FiveMSyncController extends Controller
{
    public function heartbeat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'instance_key' => ['required', 'string', 'max:100'],
            'state' => ['required', Rule::in(['online', 'offline', 'maintenance'])],
            'players_online' => ['required', 'integer', 'min:0'],
            'max_players' => ['required', 'integer', 'min:1'],
            'uptime_seconds' => ['required', 'integer', 'min:0'],
            'last_restart_at' => ['nullable', 'date'],
            'next_restart_at' => ['nullable', 'date'],
            'version' => ['nullable', 'string', 'max:100'],
        ]);

        $status = DB::transaction(function () use ($data) {
            $status = ServerStatus::query()->firstOrNew(['instance_key' => $data['instance_key']]);
            $status->fill($data);
            $status->last_heartbeat_at = now();
            $status->save();

            $recentPeak = ServerStatistic::query()
                ->where('server_status_id', $status->id)
                ->where('recorded_at', '>=', now()->subDay())
                ->max('players_online');
            $status->peak_players_24h = max((int) $recentPeak, $data['players_online']);
            $status->save();

            ServerStatistic::query()->create([
                'server_status_id' => $status->id,
                'recorded_at' => now(),
                'players_online' => $data['players_online'],
                'max_players' => $data['max_players'],
                'availability_percent' => $data['state'] === 'offline' ? 0 : 100,
            ]);

            if ($data['players_online'] === 0) {
                $this->closeOrphanedSessions();
            }

            return $status;
        });

        return response()->json(['data' => ['accepted' => true, 'server_status_id' => $status->id, 'synchronized_at' => now()->toIso8601String()]]);
    }

    public function playerEvents(Request $request): JsonResponse
    {
        $data = $request->validate([
            'events' => ['required', 'array', 'min:1', 'max:100'],
            'events.*.event' => ['required', Rule::in(['connected', 'character_selected', 'combat_stat', 'disconnected'])],
            'events.*.session_id' => ['required', 'string', 'max:120'],
            'events.*.player_ref' => ['required', 'string', 'max:255'],
            'events.*.discord_ref' => ['nullable', 'string', 'max:255', 'starts_with:discord:'],
            'events.*.character_ref' => ['nullable', 'string', 'max:255'],
            'events.*.first_name' => ['nullable', 'string', 'max:80'],
            'events.*.last_name' => ['nullable', 'string', 'max:80'],
            'events.*.occupation' => ['nullable', 'string', 'max:100'],
            'events.*.avatar_url' => ['nullable', 'url:http,https', 'max:2048'],
            'events.*.wealth' => ['nullable', 'integer', 'min:0', 'max:9007199254740991'],
            'events.*.wanted_points' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'events.*.cash_balance' => ['nullable', 'integer', 'min:0', 'max:9007199254740991'],
            'events.*.bank_balance' => ['nullable', 'integer', 'min:0', 'max:9007199254740991'],
            'events.*.kills' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'events.*.deaths' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'events.*.kills_delta' => ['nullable', 'integer', 'min:0', 'max:1'],
            'events.*.deaths_delta' => ['nullable', 'integer', 'min:0', 'max:1'],
            'events.*.properties' => ['nullable', 'array', 'max:100'],
            'events.*.properties.*' => ['string', 'max:160'],
            'events.*.vehicles' => ['nullable', 'array', 'max:200'],
            'events.*.vehicles.*' => ['string', 'max:160'],
            'events.*.achievements' => ['nullable', 'array', 'max:50'],
            'events.*.achievements.*' => ['string', 'max:120'],
            'events.*.occurred_at' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['events'] as $event) {
                $this->processEvent($event);
            }
        });

        return response()->json(['data' => ['accepted' => count($data['events'])]]);
    }

    public function avatar(Request $request): JsonResponse
    {
        $data = $request->validate([
            'player_ref' => ['required', 'string', 'max:255'],
            'character_ref' => ['required', 'string', 'max:255'],
            'image_data' => ['required', 'string', 'max:1000000'],
        ]);
        abort_unless(preg_match('/^data:image\/(png|jpeg);base64,([A-Za-z0-9+\/=]+)$/', $data['image_data'], $matches) === 1, 422, 'Avatar must be a PNG or JPEG data URL.');
        $binary = base64_decode($matches[2], true);
        abort_unless($binary !== false && strlen($binary) <= 512000, 422, 'Avatar image is invalid or too large.');
        $size = @getimagesizefromstring($binary);
        abort_unless($size && $size[0] >= 1 && $size[1] >= 1 && $size[0] <= 1024 && $size[1] <= 1024, 422, 'Avatar dimensions are invalid.');

        $characterHash = $this->privateHash($data['character_ref']);
        $character = Character::query()->where('external_ref_hash', $characterHash)->firstOrFail();
        $extension = $matches[1] === 'jpeg' ? 'jpg' : 'png';
        $filename = substr($characterHash, 0, 32).'.'.$extension;
        Storage::disk('public')->put('character-avatars/'.$filename, $binary);
        $avatarUrl = rtrim((string) config('app.frontend_url'), '/').'/api/public/character-avatars/'.$filename;
        $character->update(['avatar_url' => $avatarUrl]);
        if ($character->user_id) {
            $character->user->playerProfile()->updateOrCreate([], ['avatar_url' => $avatarUrl]);
        }

        return response()->json(['data' => ['avatar_url' => $avatarUrl]]);
    }

    private function processEvent(array $event): void
    {
        $playerHash = $this->privateHash($event['player_ref']);
        $character = null;

        if (! empty($event['character_ref'])) {
            $character = Character::query()->firstOrCreate(
                ['external_ref_hash' => $this->privateHash($event['character_ref'])],
                ['first_seen_at' => $event['occurred_at'], 'is_public' => true],
            );
            $character->fill(array_filter([
                'discord_ref_hash' => empty($event['discord_ref']) ? null : $this->privateHash($event['discord_ref']),
                'first_name' => $event['first_name'] ?? null,
                'last_name' => $event['last_name'] ?? null,
                'occupation' => $event['occupation'] ?? null,
                'avatar_url' => $event['avatar_url'] ?? null,
                'wealth' => $event['wealth'] ?? null,
                'wanted_points' => $event['wanted_points'] ?? null,
                'cash_balance' => $event['cash_balance'] ?? null,
                'bank_balance' => $event['bank_balance'] ?? null,
                'kills' => $event['kills'] ?? null,
                'deaths' => $event['deaths'] ?? null,
                'properties' => $event['properties'] ?? null,
                'vehicles' => $event['vehicles'] ?? null,
                'achievements' => $event['achievements'] ?? null,
                'leaderboard_synced_at' => $event['occurred_at'],
                'profile_synced_at' => $event['occurred_at'],
                'last_active_at' => $event['occurred_at'],
            ], fn ($value) => $value !== null))->save();
            $this->linkCharacterFromDiscord($character, $event['discord_ref'] ?? null);
            if ($event['event'] === 'combat_stat') {
                $character->update([
                    'kills' => (int) $character->kills + ($event['kills_delta'] ?? 0),
                    'deaths' => (int) $character->deaths + ($event['deaths_delta'] ?? 0),
                ]);
            }
        }

        $session = PlayerSession::query()->firstOrCreate(
            ['server_session_id' => $event['session_id']],
            ['player_ref_hash' => $playerHash, 'connected_at' => $event['occurred_at']],
        );

        if ($character && ! $session->character_id) {
            $session->character()->associate($character);
            $session->save();
        }

        if ($event['event'] !== 'disconnected') {
            $session->touch();
        }

        if ($event['event'] === 'disconnected' && ! $session->disconnected_at) {
            $disconnectedAt = Carbon::parse($event['occurred_at']);
            $duration = max(0, $session->connected_at->diffInSeconds($disconnectedAt, false));
            $session->update(['disconnected_at' => $disconnectedAt, 'duration_seconds' => $duration]);
            if ($session->character_id) {
                Character::query()->whereKey($session->character_id)->increment('playtime_seconds', $duration);
            }
        }
    }

    private function closeOrphanedSessions(): void
    {
        $graceCutoff = now()->subMinutes(max(1, (int) config('integrations.fivem.online_grace_minutes', 10)));

        PlayerSession::query()->whereNull('disconnected_at')->with('character')->each(function (PlayerSession $session) use ($graceCutoff): void {
            $lastSeenAt = $session->updated_at;
            $disconnectedAt = $lastSeenAt && $lastSeenAt->lt($graceCutoff) ? $lastSeenAt : now();
            $duration = max(0, $session->connected_at->diffInSeconds($disconnectedAt, false));
            $session->update(['disconnected_at' => $disconnectedAt, 'duration_seconds' => $duration]);

            if ($session->character_id && $duration > 0) {
                Character::query()->whereKey($session->character_id)->increment('playtime_seconds', $duration);
            }
        });
    }

    private function privateHash(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('integrations.fivem.identifier_pepper'));
    }

    private function linkCharacterFromDiscord(Character $character, ?string $discordRef): void
    {
        if (! $discordRef || $character->user_id) {
            return;
        }

        $linked = LinkedAccount::query()
            ->where('provider', 'discord')
            ->where('provider_user_id', substr($discordRef, 8))
            ->first();
        if (! $linked) {
            return;
        }

        $character->update(['user_id' => $linked->user_id]);
        if ($character->avatar_url) {
            $profile = $linked->user->playerProfile()->firstOrNew();
            $profile->avatar_url ??= $character->avatar_url;
            $profile->save();
        }
    }
}
