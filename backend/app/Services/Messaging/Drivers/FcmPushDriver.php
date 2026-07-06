<?php

declare(strict_types=1);

namespace App\Services\Messaging\Drivers;

use App\Models\Contact;
use App\Models\ContactDevice;
use App\Models\Message;
use App\Services\Messaging\Contracts\ChannelDriver;
use App\Services\Messaging\MessageSendException;
use Illuminate\Support\Facades\Http;

/**
 * Push به اپ بیمار از طریق FCM (HTTP legacy API با server key).
 * توکن دستگاه‌ها را اپ بعد از login در contact_devices ثبت می‌کند.
 */
class FcmPushDriver implements ChannelDriver
{
    public function send(Contact $contact, Message $message): array
    {
        $tokens = ContactDevice::withoutGlobalScopes()
            ->where('contact_id', $contact->id)
            ->where('is_active', true)
            ->pluck('push_token')
            ->all();

        if ($tokens === []) {
            throw new MessageSendException('push_token_missing: contact ' . $contact->id);
        }

        $response = Http::timeout(10)
            ->withHeaders(['Authorization' => 'key=' . config('messaging.push.fcm_server_key')])
            ->post(config('messaging.push.fcm_endpoint'), [
                'registration_ids' => $tokens,
                'notification' => [
                    'title' => $message->subject ?? config('app.name'),
                    'body' => $message->body,
                ],
                'data' => ['message_id' => (string) $message->id],
            ]);

        if ($response->failed()) {
            throw new MessageSendException('fcm_error: ' . $response->status());
        }

        return ['provider_message_id' => (string) data_get($response->json(), 'multicast_id')];
    }

    public function name(): string
    {
        return 'fcm';
    }
}
