<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Anthropic (Claude) API configuration
    |--------------------------------------------------------------------------
    |
    | The app talks to the Anthropic Messages API directly through Laravel's
    | HTTP client. Leave `api_key` empty to run the app without AI: the AI
    | sections then show a friendly Romanian fallback instead of crashing.
    |
    */

    'api_key' => env('ANTHROPIC_API_KEY'),

    'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com'),

    'version' => env('ANTHROPIC_VERSION', '2023-06-01'),

    'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),

    'max_tokens' => (int) env('ANTHROPIC_MAX_TOKENS', 2000),

    'timeout' => (int) env('ANTHROPIC_TIMEOUT', 60),

    // Retry policy for 429 / 5xx responses.
    'retries' => (int) env('ANTHROPIC_RETRIES', 3),
    'retry_base_ms' => (int) env('ANTHROPIC_RETRY_BASE_MS', 800),

    /*
    | Rough price estimate (USD per 1M tokens) used only to display an
    | approximate cost in the AI history. Adjust to match your plan.
    */
    'pricing' => [
        'input_per_mtok' => (float) env('ANTHROPIC_PRICE_INPUT', 3.0),
        'output_per_mtok' => (float) env('ANTHROPIC_PRICE_OUTPUT', 15.0),
    ],

];
