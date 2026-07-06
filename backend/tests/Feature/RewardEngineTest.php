<?php

declare(strict_types=1);

use App\Models\AppSubscription;
use App\Models\Contact;
use App\Models\Event;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\RewardRule;
use App\Models\Tenant;
use App\Models\Wallet;
use App\Services\RewardEngine;

// فاز ۱۶ — تست‌های حیاتی موتور پاداش (Pest)

beforeEach(function () {
    $this->tenant = Tenant::create(['name' => 'Clinic', 'slug' => 'clinic', 'cash_rewards_enabled' => false]);
    app()->instance('currentTenantId', $this->tenant->id);

    $this->referrer = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000001', 'type' => 'patient']);
    $this->referred = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000002', 'type' => 'lead']);

    $code = ReferralCode::generateFor('contact', $this->referrer->id, $this->tenant->id);
    $this->referral = Referral::create([
        'tenant_id' => $this->tenant->id,
        'referral_code_id' => $code->id,
        'referrer_type' => 'contact',
        'referrer_id' => $this->referrer->id,
        'referred_contact_id' => $this->referred->id,
        'status' => 'pending',
        'attributed_at' => now(),
        'attribution_expires_at' => now()->addDays(30),
    ]);

    RewardRule::create([
        'tenant_id' => $this->tenant->id,
        'qualifying_event' => 'visit_booked',
        'applies_to' => 'referrer',
        'points' => 80,
        'gift_subscription_days' => 180,
        'cash_amount' => 500000,
        'is_active' => true,
    ]);
});

function fireVisitBooked($test): void
{
    $event = Event::create([
        'tenant_id' => $test->tenant->id,
        'contact_id' => $test->referred->id,
        'name' => 'visit_booked',
        'occurred_at' => now(),
    ]);
    app(RewardEngine::class)->handleQualifyingEvent($event);
}

it('grants points and 180 gift days to referrer on visit_booked', function () {
    fireVisitBooked($this);

    expect($this->referrer->fresh()->points_balance)->toBe(80);
    expect(AppSubscription::where('contact_id', $this->referrer->id)->first())
        ->not->toBeNull()
        ->and(AppSubscription::where('contact_id', $this->referrer->id)->first()->source)
        ->toBe('referral_reward');
});

it('does NOT credit wallet when cash toggle is off globally and per-user', function () {
    fireVisitBooked($this);
    expect(Wallet::where('contact_id', $this->referrer->id)->exists())->toBeFalse();
});

it('credits wallet when per-user override enables cash even if tenant toggle is off', function () {
    $this->referrer->update(['cash_rewards_enabled' => true]); // تیک فردی

    fireVisitBooked($this);

    $wallet = Wallet::where('contact_id', $this->referrer->id)->first();
    expect($wallet)->not->toBeNull()
        ->and((int) $wallet->balance)->toBe(500000);
});

it('rewards the same event only once per referral (idempotent)', function () {
    fireVisitBooked($this);
    fireVisitBooked($this);

    expect($this->referrer->fresh()->points_balance)->toBe(80); // نه ۱۶۰
});

it('rejects self-referral', function () {
    $this->referral->update(['referred_contact_id' => $this->referrer->id]);

    $event = Event::create([
        'tenant_id' => $this->tenant->id,
        'contact_id' => $this->referrer->id,
        'name' => 'visit_booked',
        'occurred_at' => now(),
    ]);
    app(RewardEngine::class)->handleQualifyingEvent($event);

    expect($this->referral->fresh()->status)->toBe('rejected')
        ->and($this->referrer->fresh()->points_balance)->toBe(0);
});
