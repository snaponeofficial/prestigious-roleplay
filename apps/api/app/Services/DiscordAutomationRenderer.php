<?php

namespace App\Services;

use App\Models\DiscordAutomationRule;
use Illuminate\Support\Str;

class DiscordAutomationRenderer
{
    public const VARIABLES = ['server_name', 'server_status', 'players', 'max_players', 'restart_minutes', 'richest_player', 'most_wanted_player', 'most_active_player', 'peak_players', 'website_url', 'connect_url', 'discord_url', 'date', 'time', 'milestone', 'event_name', 'event_time', 'patch_title', 'patch_version', 'promotion_title'];

    public function render(DiscordAutomationRule $rule, array $context, bool $rememberTemplate = true): array
    {
        $templates = collect($rule->message_templates)->filter(fn ($template) => is_string($template) && trim($template) !== '')->values();
        $index = $this->templateIndex($templates->count(), $rule->last_template_index);
        $template = $templates->get($index, 'Dynasty City Roleplay update: {server_status} • {players}/{max_players} players online.');
        if ($rememberTemplate) {
            $rule->forceFill(['last_template_index' => $index])->save();
        }
        $replace = collect($context)->mapWithKeys(fn ($value, $variable) => ['{'.$variable.'}' => is_scalar($value) ? (string) $value : '—'])->all();
        $message = $this->safeMentions(strtr($template, $replace));
        $embed = $rule->embed_config ?? [];
        $description = $this->safeMentions(strtr((string) ($embed['description'] ?? $message), $replace));

        $renderedEmbed = array_filter([
            'title' => Str::limit($this->safeMentions(strtr((string) ($embed['title'] ?? $rule->name), $replace)), 256, ''),
            'description' => Str::limit($description, 4000, '…'),
            'color' => (int) hexdec(ltrim((string) ($embed['color'] ?? '#EC4899'), '#')),
            'thumbnail' => ! empty($embed['thumbnail_url']) ? ['url' => $embed['thumbnail_url']] : null,
            'image' => ! empty($embed['banner_url']) ? ['url' => $embed['banner_url']] : null,
            'url' => $embed['url'] ?? $context['website_url'],
            'fields' => [
                ['name' => 'Website', 'value' => '['.($embed['website_label'] ?? 'Open website').']('.$context['website_url'].')', 'inline' => true],
                ['name' => 'Join the city', 'value' => '['.($embed['connect_label'] ?? 'Connect with FiveM').']('.$context['connect_url'].')', 'inline' => true],
                ['name' => 'Community', 'value' => '[Join Discord]('.$context['discord_url'].')', 'inline' => true],
            ],
            'footer' => ['text' => 'Dynasty City Roleplay • Automated City Network'],
            'timestamp' => now()->toIso8601String(),
        ], fn ($value) => $value !== null);

        return array_filter([
            'content' => $rule->allow_role_mentions && $rule->mention_role_id ? '<@&'.$rule->mention_role_id.'>' : null,
            'allowed_mentions' => $rule->allow_role_mentions && $rule->mention_role_id ? ['parse' => [], 'roles' => [$rule->mention_role_id]] : ['parse' => []],
            'embeds' => [$renderedEmbed],
        ], fn ($value) => $value !== null);
    }

    private function templateIndex(int $count, ?int $previous): int
    {
        if ($count <= 1) {
            return 0;
        }

        $previous = $previous !== null && $previous >= 0 && $previous < $count ? $previous : null;
        $index = random_int(0, $count - 2);

        return $previous !== null && $index >= $previous ? $index + 1 : $index;
    }

    private function safeMentions(string $value): string
    {
        return str_ireplace(['@everyone', '@here'], ["@\u{200B}everyone", "@\u{200B}here"], $value);
    }
}
