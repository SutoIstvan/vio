<?php

// The shop assistant: a chat that finds goods by description and puts them
// in the cart. Provider keys are in config/ai.php.

return [

    // On as soon as there is an OpenAI key; CHAT_ENABLED=false hides the chat.
    'enabled' => (bool) env('CHAT_ENABLED', (string) env('OPENAI_API_KEY') !== ''),

    'model' => env('CHAT_MODEL', 'gpt-6-luna'),

    // none, low, medium, high: more effort is slower and costs more.
    'reasoning_effort' => env('CHAT_REASONING_EFFORT', 'low'),

    // Reasoning counts too.
    'max_output_tokens' => 3000,

    // Requests to the model per answer: each round of tools is one more.
    'max_steps' => 6,

    // Seconds per request to the model.
    'timeout' => 60,

    // Search by meaning (embeddings). Without a key the assistant still
    // finds goods by filters and words.
    'vectors' => [
        'enabled' => (string) env('VOYAGE_AI_KEY') !== '',
        'provider' => 'voyageai',
        'model' => 'voyage-4',
        // Changing the model or the size needs `php artisan chat:index`.
        'dimensions' => 512,
        // Seconds a buyer waits before the search goes on without vectors.
        'query_timeout' => 5,
    ],

    'limits' => [
        'message_length' => 500,
        'messages_per_minute' => 10,
        'messages_per_day' => 60,
        // Many visitors may share one address (mobile operators).
        'messages_per_ip_per_day' => 300,
        // Earlier messages sent along with a new one.
        'history_messages' => 20,
    ],

    // USD a day for all visitors together; then the chat rests until midnight.
    'daily_budget' => (float) env('CHAT_DAILY_BUDGET', 3),

    // USD per million tokens (OpenAI's price list of 24.12.2026), to count
    // the spending. A model that is not listed is counted at the highest price.
    'prices' => [
        'gpt-6-luna' => ['input' => 0.10, 'cache_write' => 0.125, 'cache_read' => 0.01, 'output' => 0.50],
        'gpt-6.1-terra' => ['input' => 1.00, 'cache_write' => 1.25, 'cache_read' => 0.05, 'output' => 5.00],
        'gpt-6.2-sol' => ['input' => 2.00, 'cache_write' => 2.50, 'cache_read' => 0.10, 'output' => 10.00],
        'gpt-6.3-astra' => ['input' => 8.00, 'cache_write' => 10.00, 'cache_read' => 0.40, 'output' => 40.00],
    ],

    'visitor' => [
        // Conversations are found by this cookie and deleted after this many
        // days of silence.
        'cookie' => 'chat_visitor',
        'lifetime_days' => 90,
    ],

];
