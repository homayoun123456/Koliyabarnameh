<?php

declare(strict_types=1);

use App\Models\CarePlan;
use App\Models\Contact;
use App\Models\Tenant;
use App\Models\UrineLog;
use App\Services\UrineKpiCalculator;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->tenant = Tenant::create(['name' => 'C', 'slug' => 'ckpi', 'timezone' => 'Asia/Tehran']);
    app()->instance('currentTenantId', $this->tenant->id);

    $contact = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989123333333', 'type' => 'patient']);
    $this->plan = CarePlan::create([
        'tenant_id' => $this->tenant->id, 'contact_id' => $contact->id,
        'starts_on' => now()->subDays(5), 'ends_on' => now()->addDays(85),
        'urine_target_ml' => 2000, 'status' => 'active',
    ]);
});

it('marks KPI achieved when daily total reaches 2000ml (sample from spec: 2050ml)', function () {
    $date = CarbonImmutable::now('Asia/Tehran');
    foreach ([250, 300, 200, 350, 400, 550] as $i => $ml) { // = 2050
        UrineLog::create([
            'tenant_id' => $this->tenant->id, 'contact_id' => $this->plan->contact_id,
            'care_plan_id' => $this->plan->id, 'logged_at' => $date->setTime(8 + $i * 2, 0)->utc(),
            'volume_ml' => $ml, 'client_uuid' => fake()->uuid(),
        ]);
    }

    $snapshot = app(UrineKpiCalculator::class)->calculateForDate($this->plan, $date);

    expect($snapshot->urine_output_total_ml)->toBe(2050)
        ->and($snapshot->urine_output_achieved)->toBeTrue();
});

it('marks KPI missed below 2000ml and fires the missed event', function () {
    Event::fake([\App\Events\DailyUrineKpiMissed::class]);
    $date = CarbonImmutable::now('Asia/Tehran');

    UrineLog::create([
        'tenant_id' => $this->tenant->id, 'contact_id' => $this->plan->contact_id,
        'care_plan_id' => $this->plan->id, 'logged_at' => $date->setTime(10, 0)->utc(),
        'volume_ml' => 800, 'client_uuid' => fake()->uuid(),
    ]);

    $snapshot = app(UrineKpiCalculator::class)->calculateForDate($this->plan, $date);

    expect($snapshot->urine_output_achieved)->toBeFalse();
    Event::assertDispatched(\App\Events\DailyUrineKpiMissed::class);
});
