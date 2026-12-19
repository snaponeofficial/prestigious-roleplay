<?php

namespace Database\Factories;

use App\Models\DiscordAutomationRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DiscordAutomationRun>
 */
class DiscordAutomationRunFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'idempotency_key' => hash('sha256', fake()->uuid()),
            'event_key' => 'community_question',
            'status' => 'queued',
            'context' => [],
            'attempts' => 0,
            'scheduled_for' => now(),
        ];
    }
}
