<?php

namespace Database\Factories;

use App\Models\DiscordAutomationRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiscordAutomationRule>
 */
class DiscordAutomationRuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3),
            'event_key' => 'community_question',
            'trigger_type' => 'event',
            'is_enabled' => true,
            'is_routine' => false,
            'message_templates' => ['Hello {server_name}! {players}/{max_players} online.'],
            'embed_config' => ['color' => '#EC4899'],
            'cooldown_seconds' => 3600,
        ];
    }
}
