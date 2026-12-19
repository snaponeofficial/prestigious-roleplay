<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('leaderboards:finalize-ended')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('discord:sync-roles')
    ->everyFiveMinutes()
    ->when(fn () => filled(config('services.discord.bot_token')) && filled(config('services.discord.guild_id')) && config('services.discord.role_map') !== [])
    ->withoutOverlapping();
Schedule::command('discord:process-automations')
    ->everyMinute()
    ->timezone('Asia/Manila')
    ->withoutOverlapping(10)
    ->onOneServer();
