<?php

namespace App\Jobs;

use App\Models\Announcement;
use App\Models\PatchNote;
use App\Services\DiscordContentPublisher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class PublishDiscordContent implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public string $type, public int $contentId)
    {
        $this->afterCommit();
    }

    public function handle(DiscordContentPublisher $publisher): void
    {
        $content = $this->type === 'announcement'
            ? Announcement::query()->findOrFail($this->contentId)
            : PatchNote::query()->findOrFail($this->contentId);

        try {
            $messageId = $this->type === 'announcement'
                ? $publisher->publishAnnouncement($content)
                : $publisher->publishPatchNote($content);
            $content->forceFill(['discord_message_id' => $messageId, 'discord_published_at' => now(), 'discord_last_error' => null])->save();
        } catch (Throwable $exception) {
            $content->forceFill(['discord_last_error' => str($exception->getMessage())->limit(1000)])->save();
            throw $exception;
        }
    }
}
