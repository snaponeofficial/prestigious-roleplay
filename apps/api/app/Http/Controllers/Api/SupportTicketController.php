<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendDiscordNotification;
use App\Models\SupportTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SupportTicketController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json($request->user()->supportTickets()->with('assignee:id,name')->withCount('messages')->latest('last_activity_at')->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category' => ['required', Rule::in(['general', 'player_report', 'bug_report', 'ban_appeal', 'donation', 'account'])],
            'subject' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
        ]);
        $ticket = DB::transaction(function () use ($request, $data) {
            $ticket = SupportTicket::query()->create([...$data, 'public_id' => Str::uuid(), 'user_id' => $request->user()->id, 'priority' => 'normal', 'status' => 'open', 'last_activity_at' => now()]);
            $ticket->messages()->create(['user_id' => $request->user()->id, 'message' => $data['description']]);

            return $ticket;
        });
        SendDiscordNotification::dispatch("New support ticket {$ticket->public_id}: {$ticket->subject}");

        return response()->json(['data' => $ticket], 201);
    }

    public function show(Request $request, SupportTicket $ticket): JsonResponse
    {
        $this->authorizeOwner($request, $ticket);

        return response()->json(['data' => $ticket->load(['messages.user:id,name', 'assignee:id,name'])]);
    }

    public function message(Request $request, SupportTicket $ticket): JsonResponse
    {
        $this->authorizeOwner($request, $ticket);
        abort_if(in_array($ticket->status, ['resolved', 'closed'], true), 422, 'This ticket is closed.');
        $data = $request->validate(['message' => ['required', 'string', 'min:2', 'max:10000']]);
        $message = $ticket->messages()->create(['user_id' => $request->user()->id, 'message' => $data['message']]);
        $ticket->update(['status' => 'open', 'last_activity_at' => now()]);
        SendDiscordNotification::dispatch("Player replied to support ticket {$ticket->public_id}.");

        return response()->json(['data' => $message], 201);
    }

    private function authorizeOwner(Request $request, SupportTicket $ticket): void
    {
        abort_unless($ticket->user_id === $request->user()->id, 404);
    }
}
