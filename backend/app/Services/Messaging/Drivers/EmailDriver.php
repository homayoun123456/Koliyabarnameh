<?php

declare(strict_types=1);

namespace App\Services\Messaging\Drivers;

use App\Models\Contact;
use App\Models\Message;
use App\Services\Messaging\Contracts\ChannelDriver;
use App\Services\Messaging\MessageSendException;
use Illuminate\Support\Facades\Mail;

/** ارسال ایمیل با Mail لاراول — mailer از config/mail.php (smtp/ses/...) */
class EmailDriver implements ChannelDriver
{
    public function send(Contact $contact, Message $message): array
    {
        if (empty($contact->email)) {
            throw new MessageSendException('email_missing: contact ' . $contact->id);
        }

        Mail::to($contact->email, trim($contact->first_name . ' ' . $contact->last_name) ?: null)
            ->send(new \App\Mail\GenericMessageMail(
                $message->subject ?? config('app.name'),
                $message->body,
            ));

        return ['provider_message_id' => null]; // SMTP شناسه برنمی‌گرداند
    }

    public function name(): string
    {
        return 'email';
    }
}
