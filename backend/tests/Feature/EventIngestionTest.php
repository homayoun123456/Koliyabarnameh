<?php

declare(strict_types=1);

use App\Models\ApiKey;
use App\Models\Contact;
use App\Models\ContactIdentity;
use App\Models\Event;
use App\Models\Tenant;
use App\Models\WebhookLog;

// فاز ۴ — تست ورودی رویداد: API استاندارد + هر دو webhook + idempotency

beforeEach(function () {
    $this->tenant = Tenant::create(['name' => 'Clinic', 'slug' => 'clinic']);
    $this->plainKey = 'test-api-key-123';
    ApiKey::create([
        'tenant_id' => $this->tenant->id,
        'name' => 'site',
        'key_hash' => hash('sha256', $this->plainKey),
        'is_active' => true,
    ]);
});

it('rejects events without an api key', function () {
    $this->postJson('/api/v1/events', ['name' => 'signup'])->assertStatus(401);
});

it('ingests an event and upserts the contact', function () {
    $response = $this->postJson('/api/v1/events', [
        'name' => 'signup',
        'idempotency_key' => 'sig-1',
        'contact' => ['phone' => '09121234567', 'first_name' => 'رضا'],
    ], ['X-Api-Key' => $this->plainKey]);

    $response->assertStatus(201)->assertJsonPath('status', 'accepted');

    $contact = Contact::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->first();
    expect($contact)->not->toBeNull()
        ->and($contact->phone)->toBe('+989121234567') // نرمال‌سازی شماره
        ->and(Event::withoutGlobalScopes()->count())->toBe(1);
});

it('ignores duplicate idempotency keys', function () {
    $payload = [
        'name' => 'signup',
        'idempotency_key' => 'sig-dup',
        'contact' => ['phone' => '09121234567'],
    ];

    $this->postJson('/api/v1/events', $payload, ['X-Api-Key' => $this->plainKey])->assertStatus(201);
    $this->postJson('/api/v1/events', $payload, ['X-Api-Key' => $this->plainKey])
        ->assertStatus(200)
        ->assertJsonPath('status', 'duplicate');

    expect(Event::withoutGlobalScopes()->count())->toBe(1)
        ->and(Contact::withoutGlobalScopes()->count())->toBe(1);
});

it('reuses the same contact for the same phone number', function () {
    $this->postJson('/api/v1/events', [
        'name' => 'signup',
        'idempotency_key' => 'e1',
        'contact' => ['phone' => '09121234567'],
    ], ['X-Api-Key' => $this->plainKey]);

    $this->postJson('/api/v1/events', [
        'name' => 'visit_booked',
        'idempotency_key' => 'e2',
        'contact' => ['phone' => '+989121234567', 'first_name' => 'رضا'],
    ], ['X-Api-Key' => $this->plainKey]);

    $contacts = Contact::withoutGlobalScopes()->get();
    expect($contacts)->toHaveCount(1)
        ->and($contacts->first()->first_name)->toBe('رضا'); // فیلد خالی پر شد
});

it('processes a completed woocommerce order into subscription_purchase', function () {
    $body = [
        'id' => 5001,
        'status' => 'completed',
        'total' => '1500000',
        'currency' => 'IRR',
        'customer_id' => 42,
        'billing' => ['phone' => '09355550001', 'email' => 'x@y.ir', 'first_name' => 'سارا'],
        'line_items' => [['name' => 'اشتراک ۶ ماهه']],
    ];

    $this->postJson('/api/webhooks/woocommerce', $body, ['X-Api-Key' => $this->plainKey])
        ->assertOk();

    $event = Event::withoutGlobalScopes()->where('name', 'subscription_purchase')->first();
    expect($event)->not->toBeNull()
        ->and($event->idempotency_key)->toBe('wc_order_5001')
        ->and(ContactIdentity::withoutGlobalScopes()
            ->where('provider', 'woocommerce')->where('external_id', '42')->exists())->toBeTrue();

    // replay همان سفارش → duplicate
    $this->postJson('/api/webhooks/woocommerce', $body, ['X-Api-Key' => $this->plainKey])->assertOk();
    expect(Event::withoutGlobalScopes()->where('name', 'subscription_purchase')->count())->toBe(1)
        ->and(WebhookLog::withoutGlobalScopes()->where('status', 'duplicate')->count())->toBe(1);
});

it('ignores non-completed woocommerce orders', function () {
    $this->postJson('/api/webhooks/woocommerce', ['id' => 1, 'status' => 'processing'],
        ['X-Api-Key' => $this->plainKey])->assertOk()->assertJsonPath('status', 'ignored');

    expect(Event::withoutGlobalScopes()->count())->toBe(0);
});

it('processes a wordpress form submission with idempotency', function () {
    $body = [
        'event_name' => 'consultation_requested',
        'submission_id' => 'wpf-777',
        'phone' => '09120000009',
        'name' => 'علی',
    ];

    $this->postJson('/api/webhooks/wordpress-form', $body, ['X-Api-Key' => $this->plainKey])->assertOk();
    $this->postJson('/api/webhooks/wordpress-form', $body, ['X-Api-Key' => $this->plainKey])->assertOk();

    expect(Event::withoutGlobalScopes()->where('name', 'consultation_requested')->count())->toBe(1);
});
