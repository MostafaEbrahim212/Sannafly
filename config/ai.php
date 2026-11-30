<?php

return [
    'enabled' => (bool) env('AI_ENABLED', true),

    'default_timeout' => (int) env('AI_DEFAULT_TIMEOUT', 45),
    'default_max_retries' => (int) env('AI_DEFAULT_MAX_RETRIES', 2),

    'max_message_length' => (int) env('AI_MAX_MESSAGE_LENGTH', 4000),
    'max_history_messages' => (int) env('AI_MAX_HISTORY_MESSAGES', 20),
    'max_tool_iterations' => (int) env('AI_MAX_TOOL_ITERATIONS', 5),
    'approval_ttl_minutes' => (int) env('AI_APPROVAL_TTL_MINUTES', 30),

    'rate_limits' => [
        'merchant_per_minute' => (int) env('AI_RATE_LIMIT_MERCHANT', 30),
        'super_admin_per_minute' => (int) env('AI_RATE_LIMIT_SUPER_ADMIN', 45),
        'customer_per_minute' => (int) env('AI_RATE_LIMIT_CUSTOMER', 20),
    ],

    'providers' => [
        'openai' => [
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'api_key' => env('OPENAI_API_KEY'),
            'default_model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        ],
        'gemini' => [
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
            'api_key' => env('GEMINI_API_KEY'),
            'default_model' => env('GEMINI_MODEL', 'gemini-2.0-flash'),
        ],
        'anthropic' => [
            'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com/v1'),
            'api_key' => env('ANTHROPIC_API_KEY'),
            'default_model' => env('ANTHROPIC_MODEL', 'claude-3-5-sonnet-latest'),
        ],
        'openai_compatible' => [
            'base_url' => env('AI_LOCAL_BASE_URL', 'http://127.0.0.1:11434/v1'),
            'api_key' => env('AI_LOCAL_API_KEY'),
            'default_model' => env('AI_LOCAL_MODEL', 'llama3.1'),
        ],
    ],
];
