<?php

declare(strict_types=1);

use App\Models\Contact;
use App\Models\ContactDevice;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\Tenant;
use App\Services\Messaging\MessageDispatcher;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

// فاز ۵ — درایورهای email / whatsapp / push

beforeEach(function () {
    $this->tenant = Tenant::create(['name' => 'Clinic', 'slug' => 'clinic']);
    app()->instance('currentTenantId', $this->tenant->id);

    $this->contact = Contact::create([
        'tenant_id' => $this->tenant->id,
        'phone' => '+989120000001',
        'email' => 'patient@example.com',
        'first_name' => 'رضا',
    ]);

    MessageTemplate::create([
        'key' => 'water_reminder', 'channel' => 'email', 'locale' => 'fa',
        'subject' => 'یادآوری آب', 'body' => 'سلام {name}، وقت نوشیدن آب است.',
    ]);
});

it('sends email messages through Laravel Mail', function () {
    config(['messaging.email_driver' => 'mail']);
    Mail::fake();

    $message = app(MessageDispatcher::class)
        ->sendTemplate($this->contact, 'water_reminder', 'email');

    Mail::assertSentCount(1);
    expect($message->fresh()->status)->toBe('sent')
        ->and($message->fresh()->provider)->toBe('email')
        ->and($message->fresh()->body)->toContain('رضا');
});

it('marks email failed-retry when contact has no email address', function () {
    config(['messaging.email_driver' => 'mail']);
    Mail::fake();
    $this->contact->update(['email' => null]);

    try {
        app(MessageDispatcher::class)->sendTemplate($this->contact, 'water_reminder', 'email');
    } catch (\App\Services\Messaging\MessageSendException) {
        // صف sync در تست exception را بالا می‌آورد — رفتار retry واقعی در صف async
    }

    Mail::assertNothingSent();
    expect(Message::first()->status)->not->toBe('sent');
});

it('sends whatsapp through Meta Cloud API when configured', function () {
    config([
        'messaging.whatsapp.driver' => 'meta',
        'messaging.whatsapp.meta.phone_number_id' => '123',
        'messaging.whatsapp.meta.access_token' => 'tok',
    ]);
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);

    $message = app(MessageDispatcher::class)
        ->sendRaw($this->contact, 'whatsapp', 'پیام تست');

    Http::assertSentCount(1);
    expect($message->fresh()->status)->toBe('sent')
        ->and($message->fresh()->provider)->toBe('whatsapp_meta')
        ->and($message->fresh()->provider_message_id)->toBe('wamid.1');
});

it('falls back to log driver for whatsapp when not configured', function () {
    config(['messaging.whatsapp.driver' => 'log']);

    $message = app(MessageDispatcher::class)->sendRaw($this->contact, 'whatsapp', 'پیام');

    expect($message->fresh()->status)->toBe('sent')
        ->and($message->fresh()->provider)->toBe('log_whatsapp');
});

it('sends push via FCM to registered devices', function () {
    config([
        'messaging.push.driver' => 'fcm',
        'messaging.push.fcm_server_key' => 'k',
    ]);
    ContactDevice::create([
        'tenant_id' => $this->tenant->id,
        'contact_id' => $this->contact->id,
        'device_uuid' => 'dev-1',
        'push_token' => 'token-1',
    ]);
    Http::fake(['fcm.googleapis.com/*' => Http::response(['multicast_id' => 99])]);

    $message = app(MessageDispatcher::class)->sendRaw($this->contact, 'push', 'یادآور', 'عنوان');

    expect($message->fresh()->status)->toBe('sent')
        ->and($message->fresh()->provider)->toBe('fcm');
});
