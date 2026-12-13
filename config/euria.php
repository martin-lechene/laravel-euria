<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Infomaniak API Token
    |--------------------------------------------------------------------------
    | Default OAuth2 token. Can be overridden via ->withToken() call.
    */

    'api_token' => env('INFOMANIAK_API_TOKEN'),

    /*
    |--------------------------------------------------------------------------
    | AI Services product id
    |--------------------------------------------------------------------------
    | Required by every route (/2/ai/{product_id}/...). List yours with
    | `php artisan euria:products` or GET /1/ai.
    */

    'product_id' => env('INFOMANIAK_AI_PRODUCT_ID'),

    /*
    |--------------------------------------------------------------------------
    | Infomaniak AI Services API Base URL
    |--------------------------------------------------------------------------
    */

    'base_url' => env('INFOMANIAK_AI_BASE_URL', 'https://api.infomaniak.com'),

    /*
    |--------------------------------------------------------------------------
    | Default models per capability
    |--------------------------------------------------------------------------
    */

    'defaults' => [
        'text' => env('EURIA_DEFAULT_TEXT_MODEL', 'mixtral'),
        'embedding' => env('EURIA_DEFAULT_EMBEDDING_MODEL', 'text-embedding-3-small'),
        'image' => env('EURIA_DEFAULT_IMAGE_MODEL', 'sdxl_lightning'),
        'audio' => env('EURIA_DEFAULT_AUDIO_MODEL', 'whisper'),
        'rerank' => env('EURIA_DEFAULT_RERANK_MODEL', 'BAAI/bge-reranker-v2-m3'),
    ],

    /*
    |--------------------------------------------------------------------------
    | HTTP Timeout (seconds)
    |--------------------------------------------------------------------------
    */

    'timeout' => env('EURIA_TIMEOUT', 60),

    /*
    |--------------------------------------------------------------------------
    | Image generation options
    |--------------------------------------------------------------------------
    */

    'image' => [
        'default_format' => env('EURIA_IMAGE_FORMAT', '1024x1024'),
        'default_count' => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Conversation persistence
    |--------------------------------------------------------------------------
    */

    'conversations' => [
        'table' => 'euria_conversations',
        'messages_table' => 'euria_conversation_messages',
    ],

    /*
    |--------------------------------------------------------------------------
    | Event logging
    |--------------------------------------------------------------------------
    */

    'events' => [
        'enabled' => env('EURIA_EVENTS_ENABLED', true),
    ],
];
