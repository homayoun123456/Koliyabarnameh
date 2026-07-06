<?php

return [
    'sms_driver' => env('SMS_DRIVER', 'log'), // kavenegar | log (قابل تعویض: melipayamak, ...)
    'kavenegar' => [
        'api_key' => env('KAVENEGAR_API_KEY'),
        'sender' => env('KAVENEGAR_SENDER', ''),
        'base_url' => 'https://api.kavenegar.com/v1',
    ],
    'max_retries' => 3,
    'retry_backoff_seconds' => [60, 300, 900],
    // زنجیره fallback زبان برای رندر template
    'locale_fallback_chain' => ['fa'],
];
