<?php

namespace App\Http\Controllers\Api\Integration;

use App\Http\Controllers\Controller;
use App\Models\Character;
use App\Models\PlayerSession;
use App\Models\ServerStatistic;
use App\Models\ServerStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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

            return $status;
        });

        return response()->json(['data' => ['accepted' => true, 'server_status_id' => $status->id, 'synchronized_at' => now()->toIso8601String()]]);
    }

    public function playerEvents(Request $request): JsonResponse
    {
        $data = $request->validate([
            'events' => ['required', 'array', 'min:1', 'max:100'],
            'events.*.event' => ['required', Rule::in(['connected', 'character_selected', 'disconnected'])],
            'events.*.session_id' => ['required', 'string', 'max:120'],
            'events.*.player_ref' => ['required', 'string', 'max:255'],
            'events.*.character_ref' => ['nullable', 'string', 'max:255'],
            'events.*.first_name' => ['nullable', 'string', 'max:80'],
            'events.*.last_name' => ['nullable', 'string', 'max:80'],
            'events.*.occupation' => ['nullable', 'string', 'max:100'],
            'events.*.occurred_at' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['events'] as $event) {
                $this->processEvent($event);
            }
        });

        return response()->json(['data' => ['accepted' => count($data['events'])]]);
    }

    public function linkAccount(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'size:8'],
            'character_ref' => ['required', 'string', 'max:255'],
        ]);
        $userId = Cache::pull('fivem-link-code:'.hash('sha256', strtoupper($data['code'])));
        abort_unless($userId, 422, 'The linking code is invalid or expired.');
        $character = Character::query()->where('external_ref_hash', $this->privateHash($data['character_ref']))->firstOrFail();
        abort_if($character->user_id && $character->user_id !== $userId, 409, 'This character is already linked to another account.');
        $character->update(['user_id' => $userId]);

        return response()->json(['data' => ['linked' => true, 'character_id' => $character->id]]);
    }

    private function processEvent(array $event): void
    {
        $playerHash = $this->privateHash($event['player_ref']);
        $character = null;

        if (! empty($event['character_ref'])) {
            $character = Character::query()->firstOrCreate(
                ['external_ref_hash' => $this->privateHash($event['character_ref'])],
                ['first_seen_at' => $event['occurred_at']],
            );
            $character->fill(array_filter([
                'first_name' => $event['first_name'] ?? null,
                'last_name' => $event['last_name'] ?? null,
                'occupation' => $event['occupation'] ?? null,
                'last_active_at' => $event['occurred_at'],
            ], fn ($value) => $value !== null))->save();
        }

        $session = PlayerSession::query()->firstOrCreate(
            ['server_session_id' => $event['session_id']],
            ['player_ref_hash' => $playerHash, 'connected_at' => $event['occurred_at']],
        );

        if ($character && ! $session->character_id) {
            $session->character()->associate($character);
            $session->save();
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

    private function privateHash(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('integrations.fivem.identifier_pepper'));
    }
}
