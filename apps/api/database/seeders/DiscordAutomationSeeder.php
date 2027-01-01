<?php

namespace Database\Seeders;

use App\Models\DiscordAutomationRule;
use Illuminate\Database\Seeder;

class DiscordAutomationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rules = [
            ['Server online', 'server_online', 'event', false, null, null, ['Online na ulit ang {server_name}! {players}/{max_players} citizens are in the city. Tara, gawa tayo ng bagong story!', 'Bukas na ang city! {server_name} is online with {players}/{max_players} players. Kita-kits sa city!']],
            ['Confirmed server offline', 'server_offline', 'event', false, null, null, ['Heads up, citizens: confirmed offline ang {server_name}. We will post again once the city is ready.', 'Temporarily unavailable ang city. The team has been notified; please watch this channel for the verified online update.']],
            ['txAdmin restart countdown', 'restart_countdown', 'event', false, null, null, ['City restart in {restart_minutes} minutes. Please finish your scene safely and reconnect after the restart.', 'Reminder: {restart_minutes} minutes bago ang restart. Secure your progress, citizens!']],
            ['Restart completed', 'restart_completed', 'event', false, null, null, ['Restart complete! Online na ulit ang city—you can reconnect now.', 'Fresh restart, fresh stories. {server_name} is ready for citizens again!']],
            ['Population milestones', 'population_milestone', 'event', false, null, null, ['City is alive! We just reached {players}/{max_players} citizens online.', '{players} players na tayo sa city! Salamat sa paggawa ng buhay na Dynasty City stories.']],
            ['Low-population invitation', 'low_population', 'conditional', true, null, null, ['Tahimik pa ang city with {players} online. Perfect time to grind, build connections, and start a scene!', 'Konti pa tayo ngayon—tara, sali sa city and bring your story to life!']],
            ['Daily grinding reminder', 'grinding_reminder', 'scheduled', true, 'daily', '18:00', ['Grinding time! Build your character, grow your business, and remember to keep every scene fair and in-character.', 'Evening grind na, citizens! Progress with purpose and create stories along the way.']],
            ['Daily community question', 'community_question', 'scheduled', true, 'daily', '12:00', ['Community question: anong RP story ang pinaka-memorable para sa iyo this week?', 'Kwentuhan tayo: if your character could change one thing in the city, ano iyon at bakit?']],
            ['Daily leaderboard report', 'daily_leaderboards', 'scheduled', false, 'daily', '21:00', ['City leaders today: Richest — {richest_player}; Most Wanted — {most_wanted_player}; Most Active — {most_active_player}.', 'Daily rankings are in! {richest_player} leads wealth, {most_wanted_player} tops wanted points, and {most_active_player} leads activity.']],
            ['Weekly city recap', 'weekly_recap', 'scheduled', false, 'weekly', '20:00', ['Weekly city recap: peak population was {peak_players}, and today we have {players}/{max_players} online. Salamat, community!', 'Another week of Dynasty City stories! Peak city population: {peak_players}. See you in the next chapter.']],
            ['Patch note published', 'patch_note_published', 'event', false, null, null, ['New patch notes are live: {patch_title}. Read the full changes on the website.', 'City update deployed! {patch_title} is now published—check the website for every change.']],
            ['Scheduled event reminders', 'event_reminder', 'event', false, null, null, ['Event reminder: {event_name} starts at {event_time}. Save the date and bring your best RP!', 'Malapit na ang {event_name}! See you at {event_time}.']],
            ['Happy hour', 'happy_hour', 'event', true, null, null, ['Happy hour is live! Join the city and enjoy the announced bonuses while they last.', 'Bonus hours na! Tara sa city and make the most of today\'s happy hour.']],
            ['Bonus rewards', 'bonus_rewards', 'event', true, null, null, ['Bonus rewards are active! Log in, participate fairly, and enjoy the city.', 'May bonus rewards ngayon, citizens! Join the city and build your next chapter.']],
        ];

        foreach ($rules as [$name, $eventKey, $trigger, $routine, $frequency, $time, $templates]) {
            DiscordAutomationRule::query()->firstOrCreate(['name' => $name], [
                'event_key' => $eventKey,
                'trigger_type' => $trigger,
                'is_enabled' => false,
                'is_routine' => $routine,
                'schedule_frequency' => $frequency,
                'schedule_time' => $time,
                'schedule_days' => $frequency === 'weekly' ? [7] : null,
                'conditions' => $eventKey === 'low_population' ? ['server_status' => 'online', 'max_players' => config('discord_automations.low_population_threshold')] : null,
                'message_templates' => $templates,
                'embed_config' => ['color' => '#EC4899'],
                'cooldown_seconds' => $routine ? 10800 : ($eventKey === 'restart_countdown' ? 0 : 3600),
            ]);
        }
    }
}
