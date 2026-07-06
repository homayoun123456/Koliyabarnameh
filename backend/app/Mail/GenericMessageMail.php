<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** ایمیل عمومی سیستم پیام‌رسانی — بدنه از message رندرشده (TemplateRenderer) می‌آید */
class GenericMessageMail extends Mailable
{
    public function __construct(
        private string $mailSubject,
        private string $mailBody,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        return new Content(htmlString: nl2br(e($this->mailBody)));
    }
}
