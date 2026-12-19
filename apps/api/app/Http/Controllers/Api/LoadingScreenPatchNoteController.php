<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\PatchNoteFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoadingScreenPatchNoteController extends Controller
{
    public function __invoke(Request $request, PatchNoteFeed $patchNotes): JsonResponse
    {
        $validated = $request->validate([
            'limit' => ['nullable', 'integer', 'between:1,10'],
        ]);
        $limit = (int) ($validated['limit'] ?? 5);
        $releases = $patchNotes->latest($limit);

        return response()->json([
            'data' => [
                'latest' => $releases->first(),
                'releases' => $releases,
            ],
            'meta' => [
                'count' => $releases->count(),
                'generated_at' => now()->toIso8601String(),
                'refresh_after_seconds' => 60,
                'timezone' => config('app.timezone'),
            ],
        ])->withHeaders([
            'Cache-Control' => 'public, max-age=60, stale-while-revalidate=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
