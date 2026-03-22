<?php

return [
    'enabled' => env('WHATSAPP_ENABLED', true),

    'evolution' => [
        'base_url' => env('WHATSAPP_EVOLUTION_BASE_URL', ''),
        'instance' => env('WHATSAPP_EVOLUTION_INSTANCE', ''),
        'token' => env('WHATSAPP_EVOLUTION_TOKEN', ''),
        'endpoints' => [
            'send_text' => env('WHATSAPP_EVOLUTION_ENDPOINT_SEND_TEXT', '/message/sendText/{instance}'),
            'connection_state' => env('WHATSAPP_EVOLUTION_ENDPOINT_CONNECTION_STATE', '/instance/connectionState/{instance}'),
            'list_groups' => env('WHATSAPP_EVOLUTION_ENDPOINT_LIST_GROUPS', '/group/fetchAllGroups/{instance}'),
        ],
    ],

    'destination' => [
        'group_id' => env('WHATSAPP_GROUP_ID', ''),
    ],

    'message' => [
        'template' => env('WHATSAPP_MESSAGE_TEMPLATE', "Novo video publicado\n\n{{video_url}}"),
        'fallback_template' => "Novo video publicado\n\n{{video_url}}",
        'diagnostic_test_template' => env('WHATSAPP_DIAGNOSTIC_TEST_MESSAGE', 'Teste de diagnostico Evolution API - {{timestamp}}'),
    ],

    'timeouts' => [
        'upstream_ms' => (int) env('WHATSAPP_UPSTREAM_TIMEOUT_MS', 1200),
    ],

    'retries' => [
        'max_attempts' => (int) env('WHATSAPP_MAX_ATTEMPTS', 3),
    ],
];