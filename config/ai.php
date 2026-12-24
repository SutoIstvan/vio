<?php

// Laravel AI SDK (laravel/ai). Only the providers this shop uses are listed;
// the shop assistant's own settings are in config/chat.php.

return [

    'default' => 'openai',

    'default_for_embeddings' => 'voyageai',

    'caching' => [
        'embeddings' => [
            'cache' => false,
            'store' => env('CACHE_STORE', 'database'),
            'individually' => true,
        ],
    ],

    'conversations' => [
        // A title would cost one more request per conversation.
        'generate_title' => false,
    ],

    'providers' => [
        'openai' => [
            'driver' => 'openai',
            'key' => env('OPENAI_API_KEY'),
            'url' => env('OPENAI_URL', 'https://api.openai.com/v1'),
            // Buyers' messages are not kept as stored responses at OpenAI.
            'store' => env('OPENAI_STORE', false),
        ],

        'voyageai' => [
            'driver' => 'voyageai',
            'key' => env('VOYAGE_AI_KEY'),
        ],
    ],

];
