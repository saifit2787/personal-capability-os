<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default AI Provider
    |--------------------------------------------------------------------------
    | Pilihan: "mock", "openai", "gemini", "openrouter"
    */
    'default' => env('AI_DEFAULT_PROVIDER', 'groq'),
    'fallback_order' => array_filter(explode(',', env('AI_FALLBACK_ORDER', 'openrouter,cloudflare,opencode,gemini,mistral_local'))),
    'daily_token_budget' => (int) env('AI_DAILY_TOKEN_BUDGET', 100000),
    // Cooldown key (detik) saat provider membalas HTTP 429.
    'key_cooldown_seconds' => (int) env('AI_KEY_COOLDOWN_SECONDS', 60),

    'providers' => [
        'mock' => [
            'driver' => 'mock',
        ],

        'openrouter' => [
            'driver' => 'openrouter',
            'api_key' => env('OPENROUTER_API_KEY'),
            'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
            'model' => env('OPENROUTER_MODEL', 'nvidia/nemotron-3.5-lightning:free'),
            'timeout' => env('AI_TIMEOUT', 60),
        ],

        'openai' => [
            'driver' => 'openai',
            'api_key' => env('OPENAI_API_KEY'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
            'timeout' => env('AI_TIMEOUT', 60),
        ],

        'gemini' => [
            'driver' => 'gemini',
            'api_key' => env('GEMINI_API_KEY'),
            'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
            'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
            'timeout' => env('AI_TIMEOUT', 60),
        ],

        'opencode' => [
            'driver' => 'opencode',
            'api_key' => env('OPENCODE_API_KEY'),
            'base_url' => env('OPENCODE_BASE_URL', 'https://opencode.ai/zen/v1'),
            'model' => env('OPENCODE_MODEL', 'opencode-default'),
            'timeout' => env('AI_TIMEOUT', 60),
        ],

        /*
        | Provider berformat OpenAI: cukup 'driver' => 'openai_compatible' + base_url.
        | Tidak perlu class PHP baru.
        */
        'groq' => [
            'driver' => 'openai_compatible',
            'api_key' => env('GROQ_API_KEY'),
            'base_url' => env('GROQ_BASE_URL', 'https://api.groq.com/openai/v1'),
            'model' => env('GROQ_MODEL', 'openai/gpt-oss-120b'),
            'timeout' => env('AI_TIMEOUT', 60),
        ],

        'cloudflare' => [
            'driver' => 'openai_compatible',
            'api_key' => env('CLOUDFLARE_API_TOKEN'),
            // URL Workers AI memuat Account ID, jadi dirakit dari .env
            'base_url' => 'https://api.cloudflare.com/client/v4/accounts/'.env('CLOUDFLARE_ACCOUNT_ID').'/ai/v1',
            'model' => env('CLOUDFLARE_MODEL', '@cf/zai-org/glm-4.7-flash'),
            'timeout' => env('AI_TIMEOUT', 60),
        ],

        'mistral' => [
            'driver' => 'openai_compatible',
            'api_key' => env('MISTRAL_API_KEY'),
            'base_url' => env('MISTRAL_BASE_URL', 'https://api.mistral.ai/openai/v1'),
            'model' => env('MISTRAL_MODEL', 'mistral-small-latest'),
            'timeout' => env('AI_TIMEOUT', 60),
        ],

        'mistral_local' => [
            'driver' => 'openai_compatible',
            'api_key' => env('MISTRAL_LOCAL_API_KEY', 'ollama'),
            'base_url' => env('MISTRAL_LOCAL_BASE_URL', 'http://ollama:11434/v1'),
            'model' => env('MISTRAL_LOCAL_MODEL', 'ministral-3:3b'),
            'timeout' => (int) env('MISTRAL_LOCAL_TIMEOUT', 900),
        ],

    ],
];
