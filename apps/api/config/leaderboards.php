<?php

return [
    'limit' => (int) env('LEADERBOARD_LIMIT', 10),
    'richest_enabled' => env('LEADERBOARD_RICHEST_ENABLED', true),
    'most_wanted_enabled' => env('LEADERBOARD_MOST_WANTED_ENABLED', true),
    'most_active_enabled' => env('LEADERBOARD_MOST_ACTIVE_ENABLED', true),
    'kills_enabled' => env('LEADERBOARD_KILLS_ENABLED', true),
];
