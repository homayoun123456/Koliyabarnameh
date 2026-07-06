<?php

declare(strict_types=1);

namespace App\Services\Messaging\Contracts;

use App\Models\Contact;
use App\Models\Message;

/**
 * فاز ۵ — قرارداد درایور کانال‌های غیرپیامکی (email/whatsapp/push).
 * هم‌قواره با SmsDriver؛ providerها بدون تغییر بقیه سیستم قابل تعویض‌اند.
 */
interface ChannelDriver
{
    /**
     * @return array{provider_message_id: ?string}
     * @throws \App\Services\Messaging\MessageSendException
     */
    public function send(Contact $contact, Message $message): array;

    public function name(): string;
}
