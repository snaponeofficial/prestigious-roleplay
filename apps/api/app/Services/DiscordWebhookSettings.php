<?php

namespace App\Services;

use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\Crypt;

class DiscordWebhookSettings
{
    private const CONFIG_KEY = 'discord_content_webhooks';

    private const ANNOUNCEMENT_SECRET_KEY = 'discord_announcement_webhook';

    private const PATCH_NOTES_SECRET_KEY = 'discord_patch_notes_webhook';

    public function get(): array
    {
        return array_merge($this->defaults(), WebsiteSetting::query()->where('key', self::CONFIG_KEY)->first()?->value ?? []);
    }

    public function public(): array
    {
        $settings = $this->get();
        $settings['announcement_webhook_configured'] = $this->webhookUrl('announcement') !== null;
        $settings['patch_notes_webhook_configured'] = $this->webhookUrl('patch_notes') !== null;

        return $settings;
    }

    public function update(array $settings): array
    {
        $config = array_merge($this->get(), $settings);
        WebsiteSetting::query()->updateOrCreate(
            ['key' => self::CONFIG_KEY],
            ['value' => $config, 'is_public' => false],
        );

        return $this->public();
    }

    public function setWebhookUrl(string $type, ?string $url): void
    {
        $key = $this->secretKey($type);
        if ($url === null) {
            WebsiteSetting::query()->where('key', $key)->delete();

            return;
        }

        WebsiteSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => ['encrypted' => Crypt::encryptString($url)], 'is_public' => false],
        );
    }

    public function webhookUrl(string $type): ?string
    {
        $value = WebsiteSetting::query()->where('key', $this->secretKey($type))->first()?->value;
        if (! is_array($value) || empty($value['encrypted'])) {
            return null;
        }

        return Crypt::decryptString($value['encrypted']);
    }

    private function secretKey(string $type): string
    {
        return $type === 'announcement' ? self::ANNOUNCEMENT_SECRET_KEY : self::PATCH_NOTES_SECRET_KEY;
    }

    private function defaults(): array
    {
        return [
            'announcement_enabled' => true,
            'announcement_auto_publish' => false,
            'announcement_color' => '#EC4899',
            'announcement_link_label' => 'Read the full announcement',
            'patch_notes_enabled' => true,
            'patch_notes_auto_publish' => false,
            'patch_notes_color' => '#9333EA',
            'patch_notes_link_label' => 'View complete patch notes',
            'webhook_name' => 'Prestigious City Reborn',
            'avatar_url' => null,
            'mention_role_id' => null,
        ];
    }
}
