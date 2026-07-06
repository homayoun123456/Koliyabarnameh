<?php

declare(strict_types=1);

namespace App\Services\Messaging\Contracts;

/** قرارداد درایور پیامک — providerهای ایرانی قابل تعویض بدون تغییر بقیه سیستم */
interface SmsDriver
{
    /**
     * @return array{provider_message_id: ?string}
     * @throws \App\Services\Messaging\SmsSendException
     */
    public function send(string $to, string $body): array;

    public function name(): string;
}
