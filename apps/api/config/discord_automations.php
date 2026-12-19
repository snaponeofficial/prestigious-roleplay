<?php

return [
    'timezone' => env('DISCORD_AUTOMATION_TIMEZONE', 'Asia/Manila'),
    'website_url' => env('DISCORD_AUTOMATION_WEBSITE_URL', 'https://prestigiousrp.niprosoft.xyz'),
    'connect_url' => env('DISCORD_AUTOMATION_CONNECT_URL', 'https://cfx.re/join/xmv9am'),
    'discord_url' => env('DISCORD_AUTOMATION_COMMUNITY_URL', 'https://discord.gg/9YJD8pWpn'),
    'offline_confirm_minutes' => (int) env('DISCORD_AUTOMATION_OFFLINE_CONFIRM_MINUTES', 3),
    'low_population_threshold' => (int) env('DISCORD_AUTOMATION_LOW_POPULATION_THRESHOLD', 10),
];
