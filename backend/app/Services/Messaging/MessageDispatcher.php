<?php

declare(strict_types=1);

namespace App\Services\Messaging;

use App\Jobs\SendMessageJob;
use App\Models\Contact;
use App\Models\Message;

/**
 * نقطه واحد ارسال پیام در کل سیستم (هشدار KPI، یادآور ویزیت، دعوت referral، broadcast).
 * پیام در DB ثبت و به صف messaging می‌رود؛ retry با backoff.
 */
class MessageDispatcher
{
    public function __construct(private TemplateRenderer $renderer) {}

    public function sendTemplate(Contact $contact, string $templateKey, string $channel = 'sms', array $vars = []): Message
    {
        $rendered = $this->renderer->render($templateKey, $channel, $contact, $vars);

        return $this->queue($contact, $channel, $rendered['body'], $rendered['subject'], $templateKey, $rendered['locale']);
    }

    public function sendRaw(Contact $contact, string $channel, string $body, ?string $subject = null): Message
    {
        return $this->queue($contact, $channel, $body, $subject, null, $contact->effectiveLocale());
    }

    private function queue(Contact $c, string $channel, string $body, ?string $subject, ?string $key, string $locale): Message
    {
        $message = Message::create([
            'tenant_id' => $c->tenant_id,
            'contact_id' => $c->id,
            'channel' => $channel,
            'template_key' => $key,
            'locale' => $locale,
            'subject' => $subject,
            'body' => $body,
            'status' => 'queued',
        ]);

        SendMessageJob::dispatch($message->id)->onQueue('messaging');

        return $message;
    }
}
