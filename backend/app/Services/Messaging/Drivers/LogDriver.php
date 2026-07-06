<?php

declare(strict_types=1);

namespace App\Services\Messaging\Drivers;

use App\Services\Messaging\Contracts\SmsDriver;
use Illuminate\Support\Facades\Log;

/** برای dev/test و fallback — پیام فقط لاگ می‌شود */
class LogDriver implements SmsDriver
{
    public function send(string $to, string $body): array
    {
        Log::info('SMS [log driver]', ['to' => $to, 'body' => $body]);

        return ['provider_message_id' => 'log_' . uniqid()];
    }

    public function name(): string
    {
        return 'log';
    }
}
