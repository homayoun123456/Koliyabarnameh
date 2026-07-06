<?php

declare(strict_types=1);

namespace App\Services\Messaging\Drivers;

use App\Services\Messaging\Contracts\SmsDriver;
use App\Services\Messaging\SmsSendException;
use Illuminate\Support\Facades\Http;

class KavenegarDriver implements SmsDriver
{
    public function send(string $to, string $body): array
    {
        $cfg = config('messaging.kavenegar');

        $response = Http::timeout(15)
            ->asForm()
            ->post("{$cfg['base_url']}/{$cfg['api_key']}/sms/send.json", [
                'receptor' => $to,
                'message' => $body,
                'sender' => $cfg['sender'],
            ]);

        if ($response->failed() || data_get($response->json(), 'return.status') !== 200) {
            throw new SmsSendException(
                'kavenegar_error: ' . (data_get($response->json(), 'return.message') ?? $response->status()),
            );
        }

        return ['provider_message_id' => (string) data_get($response->json(), 'entries.0.messageid')];
    }

    public function name(): string
    {
        return 'kavenegar';
    }
}
