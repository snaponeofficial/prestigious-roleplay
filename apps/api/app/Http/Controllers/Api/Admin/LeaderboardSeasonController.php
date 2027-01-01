<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LeaderboardSeason;
use App\Services\LeaderboardSeasonService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LeaderboardSeasonController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => LeaderboardSeason::query()->withCount('entries')->latest('starts_at')->get()]);
    }

    public function store(Request $request, LeaderboardSeasonService $service): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'slug' => ['nullable', 'string', 'max:140', 'unique:leaderboard_seasons'], 'type' => ['required', Rule::in(['weekly', 'monthly', 'seasonal', 'special'])], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at'], 'activate' => ['sometimes', 'boolean']]);
        $season = LeaderboardSeason::query()->create([...$data, 'slug' => ($data['slug'] ?? null) ?: Str::slug($data['name']), 'status' => 'draft']);
        if ($request->boolean('activate')) {
            $service->activate($season);
        }
        $this->audit($request, 'leaderboard-season.created', $season);

        return response()->json(['data' => $season->fresh()->loadCount('entries')], 201);
    }

    public function activate(Request $request, LeaderboardSeason $season, LeaderboardSeasonService $service): JsonResponse
    {
        abort_if($season->status === 'finalized', 422, 'Finalized seasons are immutable.');
        $service->activate($season);
        $this->audit($request, 'leaderboard-season.activated', $season);

        return response()->json(['data' => $season->fresh()->loadCount('entries')]);
    }

    public function finalize(Request $request, LeaderboardSeason $season, LeaderboardSeasonService $service): JsonResponse
    {
        abort_unless($season->status === 'active', 422, 'Only active seasons can be finalized.');
        $service->finalize($season);
        $this->audit($request, 'leaderboard-season.finalized', $season);

        return response()->json(['data' => $season->fresh()->loadCount('entries')]);
    }

    public function clear(Request $request): JsonResponse
    {
        $seasons = LeaderboardSeason::query()->with('entries')->get();
        $count = $seasons->count();
        $entries = $seasons->sum(fn (LeaderboardSeason $season) => $season->entries->count());
        foreach ($seasons as $season) {
            $season->entries()->delete();
            $season->delete();
        }
        AuditLog::query()->create(['user_id' => $request->user()->id, 'action' => 'leaderboard-seasons.cleared', 'auditable_type' => LeaderboardSeason::class, 'before' => ['seasons' => $count, 'entries' => $entries], 'after' => ['deleted' => true], 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);

        return response()->json(['message' => "Deleted {$count} leaderboard seasons and {$entries} ranking entries.", 'seasons' => $count, 'entries' => $entries]);
    }

    private function audit(Request $r, string $a, LeaderboardSeason $s): void
    {
        AuditLog::query()->create(['user_id' => $r->user()->id, 'action' => $a, 'auditable_type' => LeaderboardSeason::class, 'auditable_id' => $s->id, 'after' => $s->fresh()->toArray(), 'ip_address' => $r->ip(), 'user_agent' => $r->userAgent()]);
    }
}
