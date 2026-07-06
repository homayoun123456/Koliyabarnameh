<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Message;
use App\Services\Messaging\Contracts\SmsDriver;
use App\Services\Messaging\MessageSendException;
use App\Services\Messaging\SmsSendException;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $messageId) {}

    public function backoff(): array
    {
        return config('messaging.retry_backoff_seconds', [60, 300, 900]);
    }

    public function tries(): int
    {
        return (int) config('messaging.max_retries', 3);
    }

    public function handle(SmsDriver $sms): void
    {
        $message = Message::withoutGlobalScopes()->find($this->messageId);
        if (! $message || $message->status === 'sent') {
            return;
        }

        $contact = $message->contact()->withoutGlobalScopes()->first();

        try {
            // فاز ۵ — کانال‌ها: sms با درایور اختصاصی، بقیه با ChannelDriver ثبت‌شده
            [$result, $provider] = match ($message->channel) {
                'sms' => [$sms->send($contact->phone, $message->body), $sms->name()],
                'email', 'whatsapp', 'push' => (function () use ($contact, $message): array {
                    /** @var \App\Services\Messaging\Contracts\ChannelDriver $driver */
                    $driver = app("messaging.channel.{$message->channel}");

                    return [$driver->send($contact, $message), $driver->name()];
                })(),
                // inapp: در DB می‌ماند و اپ/پنل آن را می‌خواند
                default => [['provider_message_id' => null], $message->channel],
            };

            $message->update([
                'status' => 'sent',
                'provider' => $provider,
                'provider_message_id' => $result['provider_message_id'],
                'sent_at' => now(),
            ]);
        } catch (SmsSendException|MessageSendException $e) {
            $message->increment('retry_count');
            $message->update(['failed_reason' => $e->getMessage()]);

            if ($this->attempts() >= $this->tries()) {
                $message->update(['status' => 'failed']);
            }
            throw $e; // retry با backoff
        }
    }
}
