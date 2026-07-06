<?php

declare(strict_types=1);

use App\Jobs\ExpireHeldAppointmentsJob;
use App\Models\Appointment;
use App\Models\CarePlan;
use App\Models\ClinicalAlert;
use App\Models\Contact;
use App\Models\DailyKpiSnapshot;
use App\Models\Doctor;
use App\Models\Event;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\RewardRule;
use App\Models\Task;
use App\Models\Tenant;
use App\Services\AlertRuleEngine;
use App\Services\ReferralAttributor;
use App\Services\RewardEngine;
use App\Services\UrineKpiCalculator;
use Carbon\CarbonImmutable;

// فاز ۱۶ — تست‌های حیاتی: پنجره attribution، escalation متوالی، انقضای hold

beforeEach(function () {
    $this->tenant = Tenant::create(['name' => 'Clinic', 'slug' => 'clinic', 'timezone' => 'UTC']);
    app()->instance('currentTenantId', $this->tenant->id);
});

it('attributes first-touch only and blocks self referral', function () {
    $referrer = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000001']);
    $other = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000002']);
    $referred = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000003']);

    $code1 = ReferralCode::generateFor('contact', $referrer->id, $this->tenant->id);
    $code2 = ReferralCode::generateFor('contact', $other->id, $this->tenant->id);

    $attributor = app(ReferralAttributor::class);

    // خوددعوتی رد می‌شود
    expect($attributor->attribute($referrer, $code1->code))->toBeNull();

    // first touch برنده است؛ کد دوم نادیده گرفته می‌شود
    $first = $attributor->attribute($referred, $code1->code);
    $second = $attributor->attribute($referred, $code2->code);

    expect($first->referrer_id)->toBe($referrer->id)
        ->and($second->id)->toBe($first->id)
        ->and($second->referrer_id)->toBe($referrer->id)
        ->and($first->attribution_expires_at->isSameDay(now()->addDays(30)))->toBeTrue(); // پنجره ۳۰ روزه
});

it('does not reward events outside the 30-day attribution window', function () {
    $referrer = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000001']);
    $referred = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000002']);
    $code = ReferralCode::generateFor('contact', $referrer->id, $this->tenant->id);

    Referral::create([
        'tenant_id' => $this->tenant->id,
        'referral_code_id' => $code->id,
        'referrer_type' => 'contact',
        'referrer_id' => $referrer->id,
        'referred_contact_id' => $referred->id,
        'status' => 'pending',
        'attributed_at' => now()->subDays(40),
        'attribution_expires_at' => now()->subDays(10), // منقضی
    ]);

    RewardRule::create([
        'tenant_id' => $this->tenant->id, 'qualifying_event' => 'visit_booked',
        'applies_to' => 'referrer', 'points' => 80, 'gift_subscription_days' => 30,
        'is_active' => true,
    ]);

    $event = Event::create([
        'tenant_id' => $this->tenant->id, 'contact_id' => $referred->id,
        'name' => 'visit_booked', 'occurred_at' => now(),
    ]);
    app(RewardEngine::class)->handleQualifyingEvent($event);

    expect($referrer->fresh()->points_balance)->toBe(0); // پاداشی داده نشد
});

it('escalates after 2 consecutive misses (staff alert) and 3 (call task)', function () {
    $contact = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000001']);
    $plan = CarePlan::create([
        'tenant_id' => $this->tenant->id, 'contact_id' => $contact->id,
        'starts_on' => now()->subDays(10)->toDateString(),
        'ends_on' => now()->addDays(80)->toDateString(),
        'urine_target_ml' => 2000, 'status' => 'active',
    ]);

    $engine = app(AlertRuleEngine::class);
    $calculator = app(UrineKpiCalculator::class);

    // سه روز متوالی زیر هدف
    foreach ([2, 1, 0] as $daysAgo) {
        $snapshot = $calculator->calculateForDate($plan, CarbonImmutable::now()->subDays($daysAgo));
        $engine->evaluateAfterDailySnapshot($snapshot);
    }

    expect(ClinicalAlert::where('alert_type', 'low_urine_output')->exists())->toBeTrue() // روز ۱
        ->and(ClinicalAlert::where('alert_type', 'repeated_low_urine')->where('severity', 'high')->exists())->toBeTrue() // روز ۲
        ->and(Task::where('type', 'kpi_escalation')->where('priority', 'high')->exists())->toBeTrue(); // روز ۳
});

it('releases expired holds so the slot becomes bookable again', function () {
    $doctor = Doctor::create(['tenant_id' => $this->tenant->id, 'name' => 'دکتر']);
    $contact = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000001']);

    $expired = Appointment::create([
        'tenant_id' => $this->tenant->id, 'contact_id' => $contact->id, 'doctor_id' => $doctor->id,
        'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addMinutes(15),
        'status' => 'held', 'hold_expires_at' => now()->subMinutes(5),
    ]);
    $active = Appointment::create([
        'tenant_id' => $this->tenant->id, 'contact_id' => $contact->id, 'doctor_id' => $doctor->id,
        'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addMinutes(15),
        'status' => 'held', 'hold_expires_at' => now()->addMinutes(9),
    ]);

    (new ExpireHeldAppointmentsJob())->handle();

    expect($expired->fresh()->status->value)->toBe('cancelled')
        ->and($active->fresh()->status->value)->toBe('held')
        ->and(Appointment::blocking()->whereKey($expired->id)->exists())->toBeFalse();
});

it('rate limits otp requests (throttle:otp)', function () {
    \App\Models\ApiKey::create([
        'tenant_id' => $this->tenant->id, 'name' => 's',
        'key_hash' => hash('sha256', 'k'), 'is_active' => true,
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/v1/app/otp/request', ['phone' => '09121230000'], ['X-Api-Key' => 'k']);
    }

    $this->postJson('/api/v1/app/otp/request', ['phone' => '09121230000'], ['X-Api-Key' => 'k'])
        ->assertStatus(429);
});
