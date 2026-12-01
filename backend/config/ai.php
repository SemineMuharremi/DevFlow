<?php

return [
    // Config-only swap per docs/08-ai-architecture.md §2 — no code change to switch providers.
    'default_provider' => env('AI_PROVIDER', 'null'),

    'openai' => [
        'api_key' => env('AI_PROVIDER_API_KEY'),
        'model' => env('AI_OPENAI_MODEL', 'gpt-4o-mini'),
        'base_url' => env('AI_OPENAI_BASE_URL', 'https://api.openai.com/v1'),
    ],

    'timeouts' => [
        'sync' => (int) env('AI_SYNC_TIMEOUT_SECONDS', 8),
        'async' => (int) env('AI_ASYNC_TIMEOUT_SECONDS', 30),
    ],

    'circuit_breaker' => [
        'failure_threshold' => (int) env('AI_CIRCUIT_FAILURE_THRESHOLD', 5),
        'window_seconds' => (int) env('AI_CIRCUIT_WINDOW_SECONDS', 60),
        'cooldown_seconds' => (int) env('AI_CIRCUIT_COOLDOWN_SECONDS', 60),
    ],
];
