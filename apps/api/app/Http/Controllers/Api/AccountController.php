<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AccountController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load([
            'playerProfile',
            'linkedAccounts' => fn ($query) => $query->where('provider', 'discord'),
            'characters' => fn ($query) => $query->latest('last_active_at'),
        ]);

        return response()->json(['data' => [
            'id' => $user->id,
            'name' => $user->name,
            'profile' => $user->playerProfile,
            'linked_accounts' => $user->linkedAccounts,
            'characters' => $user->characters,
            'ticket_counts' => [
                'open' => $user->supportTickets()->whereNotIn('status', ['resolved', 'closed'])->count(),
                'total' => $user->supportTickets()->count(),
            ],
        ]]);
    }

    public function linkCode(Request $request): JsonResponse
    {
        $code = Str::upper(Str::random(8));
        Cache::put('fivem-link-code:'.hash('sha256', $code), $request->user()->id, now()->addMinutes(10));

        return response()->json(['data' => ['code' => $code, 'expires_in_seconds' => 600, 'command' => '/linkweb '.$code]]);
    }
}
