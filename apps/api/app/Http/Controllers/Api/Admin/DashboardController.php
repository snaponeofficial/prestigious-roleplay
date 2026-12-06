<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\AuditLog;
use App\Models\PatchNote;
use App\Models\ServerStatus;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $server = ServerStatus::query()->latest('last_heartbeat_at')->first();

        return response()->json(['data' => [
            'registered_players' => User::query()->count(),
            'online_players' => $server?->players_online,
            'open_tickets' => SupportTicket::query()->whereNotIn('status', ['resolved', 'closed'])->count(),
            'published_announcements' => Announcement::query()->where('status', 'published')->count(),
            'draft_patch_notes' => PatchNote::query()->where('deployment_status', 'draft')->count(),
            'server_state' => $server?->state ?? 'unknown',
            'recent_activity' => AuditLog::query()->latest()->limit(10)->get(),
        ]]);
    }
}
