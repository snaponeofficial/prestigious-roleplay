<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
}
