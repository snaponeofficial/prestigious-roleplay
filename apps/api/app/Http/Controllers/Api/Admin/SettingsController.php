<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\DiscordContentPublisher;
use App\Services\DiscordWebhookSettings;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class SettingsController extends Controller
{
    public function show(DiscordWebhookSettings $settings): JsonResponse
    {
        return response()->json(['data' => $settings->public()]);
    }

    public function update(Request $request, DiscordWebhookSettings $settings): JsonResponse
    {
        $data = $request->validate([
            'announcement_enabled' => ['required', 'boolean'],
            'announcement_auto_publish' => ['required', 'boolean'],
            'announcement_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'announcement_link_label' => ['required', 'string', 'max:80'],
            'patch_notes_enabled' => ['required', 'boolean'],
            'patch_notes_auto_publish' => ['required', 'boolean'],
            'patch_notes_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'patch_notes_link_label' => ['required', 'string', 'max:80'],
            'webhook_name' => ['required', 'string', 'max:80'],
            'avatar_url' => ['nullable', 'url:http,https', 'max:2048'],
            'mention_role_id' => ['nullable', 'regex:/^[0-9]{15,22}$/'],
            'announcement_webhook_url' => ['nullable', 'url:https', 'max:2048', 'regex:#^https://(?:canary\.|ptb\.)?(?:discord(?:app)?\.com)/api/webhooks/[0-9]+/[A-Za-z0-9._-]+$#'],
            'patch_notes_webhook_url' => ['nullable', 'url:https', 'max:2048', 'regex:#^https://(?:canary\.|ptb\.)?(?:discord(?:app)?\.com)/api/webhooks/[0-9]+/[A-Za-z0-9._-]+$#'],
            'clear_announcement_webhook' => ['sometimes', 'boolean'],
            'clear_patch_notes_webhook' => ['sometimes', 'boolean'],
        ]);

        if ($request->boolean('clear_announcement_webhook')) {
            $settings->setWebhookUrl('announcement', null);
        } elseif (! empty($data['announcement_webhook_url'])) {
            $settings->setWebhookUrl('announcement', $data['announcement_webhook_url']);
        }
        if ($request->boolean('clear_patch_notes_webhook')) {
            $settings->setWebhookUrl('patch_notes', null);
        } elseif (! empty($data['patch_notes_webhook_url'])) {
            $settings->setWebhookUrl('patch_notes', $data['patch_notes_webhook_url']);
        }

        unset($data['announcement_webhook_url'], $data['patch_notes_webhook_url'], $data['clear_announcement_webhook'], $data['clear_patch_notes_webhook']);
        $result = $settings->update($data);
        AuditLog::query()->create(['user_id' => $request->user()->id, 'action' => 'settings.discord-webhooks.updated', 'after' => ['announcement_configured' => $result['announcement_webhook_configured'], 'patch_notes_configured' => $result['patch_notes_webhook_configured']], 'ip_address' => $request->ip(), 'user_agent' => $request->userAgent()]);

        return response()->json(['data' => $result]);
    }

    public function test(Request $request, DiscordContentPublisher $publisher): JsonResponse
    {
        $data = $request->validate(['type' => ['required', 'in:announcement,patch_notes']]);
        try {
            $publisher->test($data['type']);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        } catch (RequestException) {
            return response()->json(['message' => 'Discord rejected the webhook. Check the URL and channel permissions.'], 502);
        }

        return response()->json(['message' => 'Test embed sent successfully.']);
    }
}
