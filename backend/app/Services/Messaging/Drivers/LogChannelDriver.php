<?php

declare(strict_types=1);

namespace App\Services\Messaging\Drivers;

use App\Models\Contact;
use App\Models\Message;
use App\Services\Messaging\Contracts\ChannelDriver;
use Illuminate\Support\Facades\Log;

/** fallback و dev برای کانال‌های غیرپیامکی — فقط لاگ (هسته بدون سرویس خارجی کار می‌کند) */
class LogChannelDriver implements ChannelDriver
{
    public function __construct(private string $channel) {}

    public function send(Contact $contact, Message $message): array
    {
        Log::info("{$this->channel} [log driver]", [
            'contact_id' => $contact->id,
            'subject' => $message->subject,
            'body' => $message->body,
        ]);

        return ['provider_message_id' => 'log_' . uniqid()];
    }

    public function name(): string
    {
        return "log_{$this->channel}";
    }
}
