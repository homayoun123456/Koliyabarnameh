<?php

declare(strict_types=1);

namespace App\Services\Messaging;

/** خطای ارسال هر کانال پیام (sms/email/whatsapp/push) — با retry/backoff مدیریت می‌شود */
class MessageSendException extends \RuntimeException {}
