<?php

declare(strict_types=1);

use App\Models\CarePlan;
use App\Models\Contact;
use App\Models\DailyKpiSnapshot;
use App\Models\StonePassageReport;
use App\Models\Tenant;
use App\Services\Reports\NinetyDayReportBuilder;

// فاز ۱۵ — گزارش ۹۰ روزه + رندر PDF

beforeEach(function () {
    $this->tenant = Tenant::create(['name' => 'Clinic', 'slug' => 'clinic']);
    app()->instance('currentTenantId', $this->tenant->id);

    $this->contact = Contact::create([
        'tenant_id' => $this->tenant->id, 'phone' => '+989120000001', 'first_name' => 'رضا',
    ]);
    $this->plan = CarePlan::create([
        'tenant_id' => $this->tenant->id, 'contact_id' => $this->contact->id,
        'starts_on' => now()->subDays(20)->toDateString(),
        'ends_on' => now()->addDays(70)->toDateString(),
        'urine_target_ml' => 2000, 'status' => 'active',
    ]);

    foreach ([1800, 2200, 2400] as $i => $ml) {
        DailyKpiSnapshot::create([
            'tenant_id' => $this->tenant->id, 'contact_id' => $this->contact->id,
            'care_plan_id' => $this->plan->id,
            'kpi_date' => now()->subDays(3 - $i)->format('Y-m-d'),
            'urine_output_total_ml' => $ml, 'urine_output_target_ml' => 2000,
            'urine_output_achieved' => $ml >= 2000, 'adherence_percent' => 60 + $i * 10,
        ]);
    }

    StonePassageReport::create([
        'tenant_id' => $this->tenant->id, 'care_plan_id' => $this->plan->id,
        'reported_at' => now()->subDays(2),
    ]);
});

it('builds the 90-day report with correct aggregates', function () {
    $report = app(NinetyDayReportBuilder::class)->build($this->plan);

    expect($report['urine_kpi']['days_tracked'])->toBe(3)
        ->and($report['urine_kpi']['days_achieved'])->toBe(2)
        ->and($report['urine_kpi']['achievement_rate_pct'])->toBe(66.7)
        ->and($report['adherence']['avg_percent'])->toBe(70.0)
        ->and($report['outcome']['stone_passage_reported'])->toBeTrue();
});

it('renders the report as a downloadable pdf', function () {
    $report = app(NinetyDayReportBuilder::class)->build($this->plan);

    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.ninety-day', ['report' => $report]);
    $binary = $pdf->output();

    expect(substr($binary, 0, 4))->toBe('%PDF')
        ->and(strlen($binary))->toBeGreaterThan(1000);
});
