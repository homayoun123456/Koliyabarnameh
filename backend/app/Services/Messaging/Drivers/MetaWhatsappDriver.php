<?php

declare(strict_types=1);

namespace App\Services\Messaging\Drivers;

use App\Models\Contact;
use App\Models\Message;
use App\Services\Messaging\Contracts\ChannelDriver;
use App\Services\Messaging\MessageSendException;
use Illuminate\Support\Facades\Http;

/**
 * WhatsApp از طریق Meta Cloud API.
 * اختیاری طبق اصل مقاومت: اگر توکن تنظیم نشده باشد driver ثبت نمی‌شود و
 * پیام whatsapp با درایور log جایگزین می‌شود — هسته هرگز به WhatsApp وابسته نیست.
 */
class MetaWhatsappDriver implements ChannelDriver
{
    public function send(Contact $contact, Message $message): array
    {
        $to = $contact->whatsapp ?: $contact->phone;
        if (empty($to)) {
            throw new MessageSendException('whatsapp_number_missing: contact ' . $contact->id);
        }

        $cfg = config('messaging.whatsapp.meta');

        $response = Http::timeout((int) config('messaging.whatsapp.timeout_seconds', 10))
            ->withToken($cfg['access_token'])
            ->post("{$cfg['base_url']}/{$cfg['phone_number_id']}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => ltrim($to, '+'),
                'type' => 'text',
                'text' => ['body' => $message->body],
            ]);

        if ($response->failed()) {
            throw new MessageSendException(
                'whatsapp_error: ' . (data_get($response->json(), 'error.message') ?? $response->status()),
            );
        }

        return ['provider_message_id' => (string) data_get($response->json(), 'messages.0.id')];
    }

    public function name(): string
    {
        return 'whatsapp_meta';
    }
}
