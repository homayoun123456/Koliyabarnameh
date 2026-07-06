<?php

declare(strict_types=1);

use App\Filament\Resources\PatientSegmentResource;
use App\Models\CarePlan;
use App\Models\Contact;
use App\Models\DailyKpiSnapshot;
use App\Models\Tenant;
use App\Services\SegmentQueryBuilder;

// فاز ۱۱ — SegmentQueryBuilder + پاک‌سازی معیارهای فرم builder

beforeEach(function () {
    $this->tenant = Tenant::create(['name' => 'Clinic', 'slug' => 'clinic']);
    app()->instance('currentTenantId', $this->tenant->id);
});

function patientWithPlanAndKpi($test, string $phone, int $urine, float $adherence, int $daysAgo = 3): Contact
{
    $contact = Contact::create([
        'tenant_id' => $test->tenant->id, 'phone' => $phone, 'type' => 'patient', 'locale' => 'fa',
    ]);
    $plan = CarePlan::create([
        'tenant_id' => $test->tenant->id, 'contact_id' => $contact->id,
        'starts_on' => now()->subDays($daysAgo)->toDateString(),
        'ends_on' => now()->addDays(90 - $daysAgo)->toDateString(),
        'status' => 'active',
    ]);
    DailyKpiSnapshot::create([
        'tenant_id' => $test->tenant->id, 'contact_id' => $contact->id, 'care_plan_id' => $plan->id,
        'kpi_date' => now()->subDay()->toDateString(),
        'urine_output_total_ml' => $urine, 'urine_output_target_ml' => 2000,
        'urine_output_achieved' => $urine >= 2000, 'adherence_percent' => $adherence,
    ]);

    return $contact;
}

it('filters by yesterday urine kpi, adherence and days-after-eswl window', function () {
    $low = patientWithPlanAndKpi($this, '+989120000001', 900, 40.0, 3);
    patientWithPlanAndKpi($this, '+989120000002', 2400, 95.0, 3);   // KPI خوب
    patientWithPlanAndKpi($this, '+989120000003', 800, 30.0, 40);   // خارج از پنجره ۱..۷

    $builder = app(SegmentQueryBuilder::class);

    $criteria = [
        'type' => 'patient',
        'days_after_eswl' => ['between' => [1, 7]],
        'urine_kpi_yesterday' => ['lt' => 2000],
        'adherence_yesterday' => ['lt' => 60],
    ];

    expect($builder->count($criteria))->toBe(1)
        ->and($builder->build($criteria)->first()->id)->toBe($low->id);
});

it('ignores unknown criteria keys (whitelist)', function () {
    patientWithPlanAndKpi($this, '+989120000001', 900, 40.0);

    $count = app(SegmentQueryBuilder::class)->count([
        'type' => 'patient',
        'malicious_key; DROP TABLE contacts' => '1',
    ]);

    expect($count)->toBe(1); // کلید ناشناخته بی‌اثر است
});

it('cleans empty builder fields so they do not become null filters', function () {
    $clean = PatientSegmentResource::cleanCriteria([
        'locale' => null,
        'country_code' => '',
        'type' => 'patient',
        'has_active_care_plan' => false,
        'min_points' => '50',
        'days_after_eswl' => ['between' => ['0' => '1', '1' => null]],
        'urine_kpi_yesterday' => ['lt' => null],
    ]);

    expect($clean)->toBe(['type' => 'patient', 'min_points' => '50']);
});
