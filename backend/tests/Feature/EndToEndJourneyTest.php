<?php

declare(strict_types=1);

use App\Jobs\CalculateDailyKpiJob;
use App\Models\ApiKey;
use App\Models\AppSubscription;
use App\Models\AvailabilityRule;
use App\Models\CarePlan;
use App\Models\ClinicalAlert;
use App\Models\Contact;
use App\Models\DailyKpiSnapshot;
use App\Models\Doctor;
use App\Models\Referral;
use App\Models\ReferralClick;
use App\Models\ReferralCode;
use App\Models\RewardRule;
use App\Models\Tenant;
use App\Models\VisitType;
use Carbon\CarbonImmutable;

/**
 * فاز ۱۶ — حلقه کامل کسب‌وکار در یک تست:
 * کلیک دعوت → ثبت‌نام با کد → رزرو ویزیت (پاداش) → تکمیل ESWL (برنامه مراقبت)
 * → ثبت ادرار کم → KPI شبانه → هشدار → پاداش‌های معرف.
 */
beforeEach(function () {
    $this->tenant = Tenant::create([
        'name' => 'Clinic', 'slug' => 'clinic', 'timezone' => 'UTC',
        'cash_rewards_enabled' => false,
        'settings' => ['invite_landing_url' => 'https://clinic.example/app'],
    ]);
    app()->instance('currentTenantId', $this->tenant->id);

    $this->plainKey = 'k1';
    ApiKey::create([
        'tenant_id' => $this->tenant->id, 'name' => 's',
        'key_hash' => hash('sha256', $this->plainKey), 'is_active' => true,
    ]);

    // قوانین پاداش قابل‌تنظیم (بخش حیاتی درخواست کارفرما)
    foreach ([
        ['signup', 20, 30, 0],
        ['visit_booked', 80, 180, 500000],
        ['eswl_completed', 150, 365, 0],
    ] as [$event, $points, $days, $cash]) {
        RewardRule::create([
            'tenant_id' => $this->tenant->id, 'qualifying_event' => $event,
            'applies_to' => 'referrer', 'points' => $points,
            'gift_subscription_days' => $days, 'cash_amount' => $cash, 'is_active' => true,
        ]);
    }

    $this->referrer = Contact::create([
        'tenant_id' => $this->tenant->id, 'phone' => '+989121111111',
        'first_name' => 'رضا', 'type' => 'patient',
        'cash_rewards_enabled' => true, // override فردی — کیف پول فعال
    ]);
    $this->code = ReferralCode::generateFor('contact', $this->referrer->id, $this->tenant->id);
});

it('runs the full journey: click → signup → booking → eswl → urine → kpi → alert → rewards', function () {
    // ۱) کلیک روی لینک دعوت — کلیک با ip هش‌شده ثبت و با ?ref= هدایت می‌شود
    $this->get('/r/' . $this->code->link_slug)
        ->assertRedirect('https://clinic.example/app?ref=' . $this->code->code);

    $click = ReferralClick::first();
    expect($click)->not->toBeNull()
        ->and($click->ip_hash)->not->toBeNull()
        ->and($click->ip_hash)->not->toContain('.'); // ip خام ذخیره نشده (حریم خصوصی)

    // ۲) ثبت‌نام با کد دعوت → attribution + پاداش signup
    $this->postJson('/api/v1/events', [
        'name' => 'signup',
        'idempotency_key' => 'signup-1',
        'contact' => ['phone' => '09122222222', 'first_name' => 'سارا', 'referral_code' => $this->code->code],
    ], ['X-Api-Key' => $this->plainKey])->assertStatus(201);

    $patient = Contact::where('phone', '+989122222222')->firstOrFail();
    $referral = Referral::where('referred_contact_id', $patient->id)->firstOrFail();
    expect($referral->referrer_id)->toBe($this->referrer->id)
        ->and($referral->alreadyRewardedFor('signup'))->toBeTrue()
        ->and($this->referrer->fresh()->points_balance)->toBe(20);

    // ۳) رزرو ویزیت از موتور اسلات → confirm → پاداش visit_booked (امتیاز+۱۸۰روز+نقدی)
    $doctor = Doctor::create(['tenant_id' => $this->tenant->id, 'name' => 'دکتر رضایی']);
    $visitType = VisitType::create([
        'tenant_id' => $this->tenant->id, 'doctor_id' => $doctor->id,
        'name' => 'پیگیری', 'duration_minutes' => 15,
    ]);
    $tomorrow = CarbonImmutable::tomorrow('UTC');
    AvailabilityRule::create([
        'tenant_id' => $this->tenant->id, 'doctor_id' => $doctor->id,
        'weekday' => (int) $tomorrow->format('w'), 'start_time' => '09:00', 'end_time' => '12:00',
        'is_active' => true,
    ]);

    $slots = $this->getJson(
        "/api/v1/doctors/{$doctor->id}/slots?visit_type_id={$visitType->id}&date={$tomorrow->toDateString()}",
        ['X-Api-Key' => $this->plainKey],
    )->assertOk()->json('slots');
    expect(count($slots))->toBeGreaterThan(0);

    $held = $this->postJson('/api/v1/appointments/hold', [
        'doctor_id' => $doctor->id, 'visit_type_id' => $visitType->id,
        'contact_id' => $patient->id, 'starts_at' => $slots[0]['starts_at_utc'],
    ], ['X-Api-Key' => $this->plainKey])->assertStatus(201)->json('appointment_id');

    $this->postJson("/api/v1/appointments/{$held}/confirm", [], ['X-Api-Key' => $this->plainKey])
        ->assertOk();

    expect($this->referrer->fresh()->points_balance)->toBe(100) // 20 + 80
        ->and(AppSubscription::where('contact_id', $this->referrer->id)->count())->toBe(2) // 30 + 180 روز زنجیره‌ای
        ->and(\App\Models\Wallet::where('contact_id', $this->referrer->id)->value('balance'))->toBe(500000);

    // ۴) تکمیل ESWL → برنامه مراقبت ۹۰ روزه خودکار + پاداش eswl_completed
    $this->postJson('/api/v1/events', [
        'name' => 'eswl_completed',
        'idempotency_key' => 'eswl-1',
        'contact' => ['phone' => '+989122222222'],
    ], ['X-Api-Key' => $this->plainKey])->assertStatus(201);

    $plan = CarePlan::where('contact_id', $patient->id)->where('status', 'active')->firstOrFail();
    expect($plan->urine_target_ml)->toBe(2000)
        ->and($this->referrer->fresh()->points_balance)->toBe(250); // + 150

    // اشتراک‌های هدیه زنجیره‌ای شدند (تمدید هوشمند): 30 + 180 + 365
    $subscriptions = AppSubscription::where('contact_id', $this->referrer->id)
        ->orderBy('starts_at')->get();
    expect($subscriptions)->toHaveCount(3);
    expect($subscriptions[1]->starts_at->timestamp)->toBe($subscriptions[0]->ends_at->timestamp)
        ->and($subscriptions[2]->starts_at->timestamp)->toBe($subscriptions[1]->ends_at->timestamp);

    // ۵) ثبت ادرار آفلاین (batch با client_uuid) — عمداً کمتر از هدف
    $this->postJson('/api/v1/urine-logs', [
        'contact_id' => $patient->id,
        'logs' => [
            ['client_uuid' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaa1', 'logged_at' => now()->subHours(6)->toIso8601String(), 'volume_ml' => 400],
            ['client_uuid' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaa2', 'logged_at' => now()->subHours(3)->toIso8601String(), 'volume_ml' => 500, 'pain_level' => 8],
        ],
    ], ['X-Api-Key' => $this->plainKey])->assertStatus(201);

    // ارسال دوباره همان batch → duplicate بدون رکورد جدید (sync آفلاین امن)
    $this->postJson('/api/v1/urine-logs', [
        'contact_id' => $patient->id,
        'logs' => [['client_uuid' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaa1', 'logged_at' => now()->toIso8601String(), 'volume_ml' => 400]],
    ], ['X-Api-Key' => $this->plainKey])
        ->assertStatus(201)
        ->assertJsonPath('results.0.status', 'duplicate');

    // ۶) KPI شبانه: 900ml < 2000 → snapshot + هشدار + (درد ۸ → high risk critical)
    (new CalculateDailyKpiJob($plan->id, now()->toDateString()))->handle(
        app(\App\Services\UrineKpiCalculator::class),
        app(\App\Services\AlertRuleEngine::class),
    );

    $snapshot = DailyKpiSnapshot::where('care_plan_id', $plan->id)->firstOrFail();
    expect($snapshot->urine_output_total_ml)->toBe(900)
        ->and($snapshot->urine_output_achieved)->toBeFalse();

    expect(ClinicalAlert::where('contact_id', $patient->id)->where('alert_type', 'low_urine_output')->exists())->toBeTrue()
        ->and(ClinicalAlert::where('contact_id', $patient->id)
            ->where('alert_type', 'high_risk')->where('severity', 'critical')->exists())->toBeTrue();

    // ۷) ضدتکرار پاداش: رویداد تکراری eswl_completed پاداش دوباره نمی‌دهد
    $this->postJson('/api/v1/events', [
        'name' => 'eswl_completed',
        'idempotency_key' => 'eswl-2',
        'contact' => ['phone' => '+989122222222'],
    ], ['X-Api-Key' => $this->plainKey])->assertStatus(201);

    expect($this->referrer->fresh()->points_balance)->toBe(250); // بدون تغییر
});
