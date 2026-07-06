<?php

return [
    // null = فقط Rule Engine داخلی (هسته بدون AI خارجی کامل کار می‌کند)
    'driver' => env('AI_DRIVER', 'null'), // null | anthropic | openai
    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => 'claude-haiku-4-5-20251001',
        'base_url' => 'https://api.anthropic.com/v1',
    ],
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
    ],
    'timeout_seconds' => 12, // اگر AI جواب نداد → fallback فوری به rule engine
];
