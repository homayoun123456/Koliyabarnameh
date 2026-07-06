<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Message;
use App\Services\Messaging\Contracts\SmsDriver;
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
            $result = match ($message->channel) {
                'sms' => $sms->send($contact->phone, $message->body),
                // فازهای بعد: email, whatsapp, push
                default => ['provider_message_id' => null],
            };

            $message->update([
                'status' => 'sent',
                'provider' => $message->channel === 'sms' ? $sms->name() : $message->channel,
                'provider_message_id' => $result['provider_message_id'],
                'sent_at' => now(),
            ]);
        } catch (SmsSendException $e) {
            $message->increment('retry_count');
            $message->update(['failed_reason' => $e->getMessage()]);

            if ($this->attempts() >= $this->tries()) {
                $message->update(['status' => 'failed']);
            }
            throw $e; // retry با backoff
        }
    }
}
