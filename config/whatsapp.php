<?php

return [
    'enabled' => env('WHATSAPP_ENABLED', true),

    'evolution' => [
        'base_url' => env('WHATSAPP_EVOLUTION_BASE_URL', ''),
        'instance' => env('WHATSAPP_EVOLUTION_INSTANCE', ''),
        'token' => env('WHATSAPP_EVOLUTION_TOKEN', ''),
    ],

    'destination' => [
        'group_id' => env('WHATSAPP_GROUP_ID', ''),
    ],

    'message' => [
        'template' => env('WHATSAPP_MESSAGE_TEMPLATE', "Novo video publicado\n\n{{video_url}}"),
        'fallback_template' => "Novo video publicado\n\n{{video_url}}",
    ],

    'timeouts' => [
        'upstream_ms' => (int) env('WHATSAPP_UPSTREAM_TIMEOUT_MS', 1200),
    ],

    'retries' => [
        'max_attempts' => (int) env('WHATSAPP_MAX_ATTEMPTS', 3),
    ],
];