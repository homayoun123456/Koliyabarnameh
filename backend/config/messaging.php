<?php

return [
    'sms_driver' => env('SMS_DRIVER', 'log'), // kavenegar | log (قابل تعویض: melipayamak, ...)
    'kavenegar' => [
        'api_key' => env('KAVENEGAR_API_KEY'),
        'sender' => env('KAVENEGAR_SENDER', ''),
        'base_url' => 'https://api.kavenegar.com/v1',
    ],
    // فاز ۵ — کانال‌های غیرپیامکی
    'email_driver' => env('EMAIL_CHANNEL_DRIVER', 'mail'), // mail | log

    'whatsapp' => [
        'driver' => env('WHATSAPP_DRIVER', 'log'), // meta | log (اختیاری — قطع آن هسته را نمی‌خواباند)
        'timeout_seconds' => 10,
        'meta' => [
            'base_url' => env('WHATSAPP_META_BASE_URL', 'https://graph.facebook.com/v19.0'),
            'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
            'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        ],
    ],

    'push' => [
        'driver' => env('PUSH_DRIVER', 'log'), // fcm | log
        'fcm_endpoint' => env('FCM_ENDPOINT', 'https://fcm.googleapis.com/fcm/send'),
        'fcm_server_key' => env('FCM_SERVER_KEY'),
    ],

    'max_retries' => 3,
    'retry_backoff_seconds' => [60, 300, 900],
    // زنجیره fallback زبان برای رندر template
    'locale_fallback_chain' => ['fa'],
];
