<?php

namespace Database\Factories;

use App\Models\DiscordWebhookDestination;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiscordWebhookDestination>
 */
class DiscordWebhookDestinationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'channel_label' => '#'.fake()->word(),
            'webhook_url' => 'https://discord.com/api/webhooks/'.fake()->numerify('##########').'/'.fake()->regexify('[A-Za-z0-9_-]{40}'),
            'is_enabled' => true,
            'cooldown_seconds' => 900,
            'health_status' => 'untested',
        ];
    }
}
