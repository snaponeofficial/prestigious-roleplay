<?php

namespace App\Jobs;

use App\Models\DiscordAutomationRun;
use App\Services\DiscordAutomationRenderer;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Throwable;

class DeliverDiscordAutomation implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public int $timeout = 30;

    public function __construct(public int $runId) {}

    public function uniqueId(): string
    {
        return (string) $this->runId;
    }

    public function backoff(): array
    {
        return [30, 60, 180, 300];
    }

    public function handle(DiscordAutomationRenderer $renderer): void
    {
        $run = DiscordAutomationRun::query()->with(['rule', 'destination'])->findOrFail($this->runId);
        if ($run->status === 'success' || ! $run->destination?->is_enabled) {
            return;
        }

        $run->update(['status' => 'sending', 'attempts' => $run->attempts + 1, 'started_at' => now()]);
        $payload = $run->payload ?: ($run->rule ? $renderer->render($run->rule, $run->context ?? []) : []);
        $run->update(['payload' => $payload]);

        try {
            $response = Http::asJson()->acceptJson()->connectTimeout(3)->timeout(12)
                ->post($run->destination->webhook_url.'?wait=true', $payload)
                ->throw();
            $run->update(['status' => 'success', 'discord_message_id' => $response->json('id'), 'delivered_at' => now(), 'error' => null]);
            $run->destination->update(['health_status' => 'healthy', 'last_success_at' => now(), 'last_error' => null]);
        } catch (Throwable $exception) {
            $message = str($exception->getMessage())->limit(1000)->toString();
            $run->update(['status' => 'failed', 'error' => $message, 'failed_at' => now()]);
            $run->destination->update(['health_status' => 'unhealthy', 'last_failure_at' => now(), 'last_error' => $message]);
            throw $exception;
        }
    }
}
