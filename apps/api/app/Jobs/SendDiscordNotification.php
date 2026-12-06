<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class SendDiscordNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public string $content) {}

    public function handle(): void
    {
        $token = config('services.discord.bot_token');
        $channel = config('services.discord.notification_channel_id');
        if (! $token || ! $channel) {
            return;
        }

        Http::acceptJson()->withToken($token, 'Bot')->post("https://discord.com/api/v10/channels/{$channel}/messages", [
            'content' => Str::limit($this->content, 1900),
            'allowed_mentions' => ['parse' => []],
        ])->throw();
    }
}
