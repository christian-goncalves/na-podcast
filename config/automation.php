<?php

return [
    'enabled' => env('AUTOMATION_ENABLED', true),

    'schedule' => [
        'poll_every_minutes' => (int) env('AUTOMATION_POLL_EVERY_MINUTES', 5),
    ],

    'queue' => [
        'connection' => env('AUTOMATION_QUEUE_CONNECTION', env('QUEUE_CONNECTION', 'database')),
        'queue_name' => env('AUTOMATION_QUEUE_NAME', 'default'),
    ],

    'limits' => [
        'dispatch_batch_size' => (int) env('AUTOMATION_DISPATCH_BATCH_SIZE', 20),
    ],
];
