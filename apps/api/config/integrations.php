<?php

return [
    'fivem' => [
        'key' => env('FIVEM_SYNC_KEY'),
        'secret' => env('FIVEM_SYNC_SECRET'),
        'identifier_pepper' => env('FIVEM_IDENTIFIER_PEPPER', env('FIVEM_SYNC_SECRET')),
        'clock_tolerance_seconds' => (int) env('FIVEM_CLOCK_TOLERANCE', 300),
        'online_grace_minutes' => (int) env('FIVEM_ONLINE_GRACE_MINUTES', 10),
    ],
];
