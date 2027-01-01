<?php

namespace App\Services;

use App\Models\Rule;
use App\Models\RuleCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GitBookRuleImporter
{
    private const SOURCES = [
        'general-and-discord' => ['General and Discord rules', 'https://prestigious-roleplay-2.gitbook.io/docs/rules-and-regulations/general.md'],
        'zone-rules' => ['Zone rules', 'https://prestigious-roleplay-2.gitbook.io/docs/rules-and-regulations/zones.md'],
        'gang-rules' => ['Gang rules', 'https://prestigious-roleplay-2.gitbook.io/docs/rules-and-regulations/gangs.md'],
        'holdup-and-hostage' => ['Holdup and hostage rules', 'https://prestigious-roleplay-2.gitbook.io/docs/rules-and-regulations/holdup-hostage.md'],
        'robbery-and-heists' => ['Robbery and heist rules', 'https://prestigious-roleplay-2.gitbook.io/docs/rules-and-regulations/robbery.md'],
        'illegal-activities' => ['Illegal activity rules', 'https://prestigious-roleplay-2.gitbook.io/docs/rules-and-regulations/illegal.md'],
        'tickets-pov-pc-checks' => ['Ticket, POV and PC check rules', 'https://prestigious-roleplay-2.gitbook.io/docs/rules-and-regulations/tickets.md'],
    ];

    public function sync(): array
    {
        $documents = [];
        foreach (self::SOURCES as $slug => [$name, $url]) {
            $response = Http::accept('text/markdown')->timeout(20)->retry(2, 300)->get($url);
            if (! $response->successful()) {
                throw new RuntimeException("GitBook returned HTTP {$response->status()} for {$name}.");
            }
            $documents[$slug] = compact('name', 'url') + ['sections' => $this->parse($response->body())];
        }

        return DB::transaction(function () use ($documents): array {
            $categoryCount = 0;
            $ruleCount = 0;
            foreach ($documents as $categoryIndex => $document) {
                $category = RuleCategory::query()->updateOrCreate(['slug' => $categoryIndex], [
                    'name' => $document['name'],
                    'description' => 'Official Dynasty City Roleplay handbook · synchronized from GitBook',
                    'sort_order' => $categoryCount,
                    'is_published' => true,
                ]);
                $categoryCount++;
                foreach ($document['sections'] as $index => $section) {
                    Rule::query()->updateOrCreate(['rule_category_id' => $category->id, 'rule_number' => (string) ($index + 1)], [
                        'slug' => $categoryIndex.'-'.Str::slug($section['title']).'-'.($index + 1),
                        'title' => $section['title'],
                        'description' => $section['content'],
                        'sort_order' => $index,
                        'is_published' => true,
                        'published_at' => now(),
                    ]);
                    $ruleCount++;
                }
            }

            return ['categories' => $categoryCount, 'rules' => $ruleCount];
        });
    }

    private function parse(string $markdown): array
    {
        $markdown = preg_replace('/^> For the complete documentation index.*?\n\n/s', '', $markdown) ?? $markdown;
        $markdown = preg_split('/\n---\n\n# Agent Instructions/', $markdown, 2)[0];
        $parts = preg_split('/^##\s+(.+)$/m', $markdown, -1, PREG_SPLIT_DELIM_CAPTURE);
        $sections = [];
        for ($index = 1; $index < count($parts); $index += 2) {
            $title = trim($parts[$index]);
            $content = trim($parts[$index + 1] ?? '');
            if ($content !== '' && ! str_starts_with($title, 'Querying This Documentation')) {
                $sections[] = compact('title', 'content');
            }
        }
        if ($sections === []) {
            throw new RuntimeException('GitBook returned a rules page without readable sections.');
        }

        return $sections;
    }
}
