<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\PatchNote;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class DiscordContentPublisher
{
    public function __construct(private readonly DiscordWebhookSettings $settings) {}

    public function publishAnnouncement(Announcement $announcement): string
    {
        $config = $this->settings->get();
        $url = $this->webhook('announcement', $config);
        $category = str($announcement->category)->replace('_', ' ')->title()->toString();
        $description = $this->description($announcement->excerpt, $announcement->content);
        $websiteUrl = rtrim((string) config('app.frontend_url'), '/').'/announcements#announcement-'.$announcement->id;

        $response = $this->send($url, $this->payload($config, [
            'author' => $this->author('Official Announcement', $config),
            'title' => Str::limit($announcement->title, 256, ''),
            'url' => $websiteUrl,
            'description' => $description,
            'color' => $this->color($config['announcement_color']),
            'fields' => [
                ['name' => 'Category', 'value' => $category, 'inline' => true],
                ['name' => 'Published', 'value' => $this->discordTime($announcement->published_at ?? now()), 'inline' => true],
                ['name' => 'Continue on the website', 'value' => '['.$config['announcement_link_label']."]({$websiteUrl})", 'inline' => false],
            ],
            ...$this->image($announcement->cover_image_url),
            'footer' => $this->footer('Prestigious City Reborn • Official Announcement', $config),
            'timestamp' => ($announcement->published_at ?? now())->toIso8601String(),
        ]));

        return (string) $response->json('id');
    }

    public function publishPatchNote(PatchNote $patchNote): string
    {
        $config = $this->settings->get();
        $url = $this->webhook('patch_notes', $config);
        $description = $this->description($patchNote->summary, $patchNote->content);
        $websiteUrl = rtrim((string) config('app.frontend_url'), '/').'/patch-notes#patch-'.$patchNote->id;

        $response = $this->send($url, $this->payload($config, [
            'author' => $this->author('Development Update', $config),
            'title' => Str::limit("v{$patchNote->version} — {$patchNote->title}", 256, ''),
            'url' => $websiteUrl,
            'description' => $description,
            'color' => $this->color($config['patch_notes_color']),
            'fields' => [
                ['name' => 'Release', 'value' => "`v{$patchNote->version}`", 'inline' => true],
                ['name' => 'Status', 'value' => str($patchNote->deployment_status)->replace('_', ' ')->title()->toString(), 'inline' => true],
                ['name' => 'Published', 'value' => $this->discordTime($patchNote->published_at ?? now()), 'inline' => true],
                ['name' => 'Continue on the website', 'value' => '['.$config['patch_notes_link_label']."]({$websiteUrl})", 'inline' => false],
            ],
            ...$this->image($patchNote->cover_image_url),
            'footer' => $this->footer('Prestigious City Reborn • Patch Notes', $config),
            'timestamp' => ($patchNote->published_at ?? now())->toIso8601String(),
        ]));

        return (string) $response->json('id');
    }

    public function test(string $type): void
    {
        $config = $this->settings->get();
        $url = $this->webhook($type, $config);
        $label = $type === 'announcement' ? 'Announcement' : 'Patch Notes';
        $color = $type === 'announcement' ? $config['announcement_color'] : $config['patch_notes_color'];
        $this->send($url, $this->payload($config, [
            'author' => $this->author("{$label} Integration", $config),
            'title' => 'Webhook connected successfully',
            'description' => "Your **{$label}** webhook is configured and ready to publish polished community updates.",
            'color' => $this->color($color),
            'fields' => [['name' => 'Status', 'value' => '✅ Ready', 'inline' => true], ['name' => 'Source', 'value' => 'Admin Settings', 'inline' => true]],
            'footer' => $this->footer('Prestigious City Reborn • Integration Test', $config),
            'timestamp' => now()->toIso8601String(),
        ]));
    }

    private function send(string $url, array $payload): Response
    {
        $separator = str_contains($url, '?') ? '&' : '?';

        return Http::asJson()->acceptJson()->timeout(10)->retry(2, 400)->post($url.$separator.'wait=true', $payload)->throw();
    }

    private function payload(array $config, array $embed): array
    {
        $roleId = $config['mention_role_id'] ?: null;

        return array_filter([
            'username' => Str::limit($config['webhook_name'], 80, ''),
            'avatar_url' => $config['avatar_url'] ?: null,
            'content' => $roleId ? "<@&{$roleId}>" : null,
            'allowed_mentions' => $roleId ? ['parse' => [], 'roles' => [$roleId]] : ['parse' => []],
            'embeds' => [$embed],
        ], fn ($value) => $value !== null);
    }

    private function webhook(string $type, array $config): string
    {
        $enabledKey = $type === 'announcement' ? 'announcement_enabled' : 'patch_notes_enabled';
        $url = $this->settings->webhookUrl($type);
        if (! $config[$enabledKey] || ! $url) {
            throw new RuntimeException(str($type)->replace('_', ' ')->title().' Discord webhook is disabled or not configured.');
        }

        return $url;
    }

    private function description(?string $summary, string $content): string
    {
        $summaryText = $summary ? '**'.trim($summary).'**' : null;
        $body = trim($content);

        return Str::limit(implode("\n\n", array_filter([$summaryText, $body])), 4000, "\n\n… Read the complete update on the website.");
    }

    private function color(string $hex): int
    {
        return (int) hexdec(ltrim($hex, '#'));
    }

    private function discordTime(CarbonInterface $date): string
    {
        return '<t:'.$date->getTimestamp().':F>';
    }

    private function author(string $name, array $config): array
    {
        return array_filter(['name' => "Prestigious City Reborn • {$name}", 'icon_url' => $config['avatar_url'] ?: null]);
    }

    private function footer(string $text, array $config): array
    {
        return array_filter(['text' => $text, 'icon_url' => $config['avatar_url'] ?: null]);
    }

    private function image(?string $url): array
    {
        return $url ? ['image' => ['url' => $url]] : [];
    }
}
