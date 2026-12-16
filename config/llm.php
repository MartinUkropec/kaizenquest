<?php

return [
    /*
    | Where AI calls go:
    | - "anthropic":   Claude API via the official PHP SDK, billed per token (works anywhere, incl. Docker).
    | - "claude_code": the locally installed Claude Code CLI in headless mode, covered by your Claude
    |                  subscription. Local machine only; the monthly USD budget does not apply.
    */
    'driver' => env('LLM_DRIVER', 'anthropic'),

    'claude_code' => [
        // Absolute path recommended: PHP-FPM (Herd) does not see your shell PATH.
        'binary' => env('CLAUDE_CODE_BINARY', 'claude'),
        'timeout' => (int) env('CLAUDE_CODE_TIMEOUT', 300),
    ],

    /*
    | Primary model for all AI features and the model used when the primary one refuses
    | a request (stop_reason = "refusal") or is overloaded. The fallback is application-side
    | so every attempt is logged separately in llm_calls.
    */
    'model' => env('LLM_MODEL', 'claude-opus-5-5'),
    'fallback_model' => env('LLM_FALLBACK_MODEL', 'claude-opus-5'),

    // Hard monthly spend cap in USD; AI features stop (with a clear message) once reached.
    'monthly_budget_usd' => (float) env('LLM_MONTHLY_BUDGET', 10),

    // Effort per feature: chat stays cheap and quick, the weekly review gets more thought.
    'effort' => [
        'tutor' => 'low',
        'quiz' => 'medium',
        'weekly_review' => 'high',
    ],

    /*
    | USD per 1M tokens. Keep in sync with the provider's price list; cache writes are
    | billed at 1.25x input for the default 5-minute TTL.
    */
    'pricing' => [
        'claude-opus-5-5' => ['input' => 4.00, 'output' => 20.00, 'cache_read' => 0.20],
        'claude-opus-5' => ['input' => 5.00, 'output' => 25.00, 'cache_read' => 0.50],
        'claude-sonnet-5-5' => ['input' => 2.00, 'output' => 10.00, 'cache_read' => 0.10],
        'claude-haiku-5-5' => ['input' => 0.10, 'output' => 0.50, 'cache_read' => 0.01],
    ],
];
