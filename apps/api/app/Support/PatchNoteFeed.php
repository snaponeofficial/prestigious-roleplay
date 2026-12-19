<?php

namespace App\Support;

use App\Models\PatchNote;
use Illuminate\Support\Collection;

class PatchNoteFeed
{
    private const CHANGE_TYPES = [
        'new' => 'NEW',
        'fixed' => 'FIXED',
        'improved' => 'IMPROVED',
        'changed' => 'CHANGED',
        'removed' => 'REMOVED',
        'security' => 'SECURITY',
        'updated' => 'UPDATED',
    ];

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function latest(int $limit): Collection
    {
        return PatchNote::query()
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->limit($limit)
            ->get([
                'id',
                'version',
                'title',
                'slug',
                'summary',
                'content',
                'cover_image_url',
                'deployment_status',
                'published_at',
                'deployed_at',
            ])
            ->map(fn (PatchNote $patchNote): array => $this->payload($patchNote))
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(PatchNote $patchNote): array
    {
        $frontendUrl = rtrim((string) config('app.frontend_url'), '/');

        return [
            'id' => $patchNote->id,
            'version' => $patchNote->version,
            'title' => $patchNote->title,
            'slug' => $patchNote->slug,
            'summary' => $patchNote->summary,
            'content' => $patchNote->content,
            'changes' => $this->changes($patchNote->content),
            'cover_image_url' => $patchNote->cover_image_url,
            'deployment_status' => $patchNote->deployment_status,
            'published_at' => $patchNote->published_at?->toIso8601String(),
            'deployed_at' => $patchNote->deployed_at?->toIso8601String(),
            'website_url' => $frontendUrl.'/patch-notes/'.$patchNote->slug,
        ];
    }

    /**
     * @return array<int, array{type: string, text: string}>
     */
    private function changes(string $content): array
    {
        $type = self::CHANGE_TYPES['updated'];
        $changes = [];

        foreach (preg_split('/\R/', $content) ?: [] as $rawLine) {
            $line = trim($rawLine);

            if ($line === '') {
                continue;
            }

            $heading = strtolower(trim((string) preg_replace('/^#+\s*|:$/', '', $line)));

            if (isset(self::CHANGE_TYPES[$heading])) {
                $type = self::CHANGE_TYPES[$heading];

                continue;
            }

            $text = trim((string) preg_replace('/^(?:[-*•]|\d+[.)])\s*/u', '', $line));

            if ($text !== '') {
                $changes[] = ['type' => $type, 'text' => $text];
            }
        }

        return $changes;
    }
}
