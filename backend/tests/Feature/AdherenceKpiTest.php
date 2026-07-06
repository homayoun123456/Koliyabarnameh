<?php

declare(strict_types=1);

use App\Models\CarePlanTask;
use App\Models\CareTaskOccurrence;
use App\Models\CareTaskResponse;
use App\Models\Contact;
use App\Models\Event;
use App\Models\Tenant;
use App\Services\CarePlanFactory;
use App\Services\UrineKpiCalculator;
use Carbon\CarbonImmutable;

// فاز ۹ — adherence_percent واقعی + water_intake_total_ml در snapshot شبانه

beforeEach(function () {
    $this->tenant = Tenant::create(['name' => 'Clinic', 'slug' => 'clinic', 'timezone' => 'UTC']);
    app()->instance('currentTenantId', $this->tenant->id);

    $this->contact = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000001']);

    $event = Event::create([
        'tenant_id' => $this->tenant->id, 'contact_id' => $this->contact->id,
        'name' => 'eswl_completed', 'occurred_at' => now()->subDays(2),
    ]);
    $this->plan = app(CarePlanFactory::class)->createFromEswlCompletion($event);
});

it('computes real adherence, water intake and marks overdue occurrences missed', function () {
    $yesterday = CarbonImmutable::yesterday('UTC');
    $waterTask = CarePlanTask::where('type', 'water_intake')->first();

    // ۴ occurrence دیروز: ۲ پاسخ‌داده، ۲ بی‌پاسخ
    $occurrences = collect([9, 11, 13, 15])->map(fn ($h) => CareTaskOccurrence::create([
        'tenant_id' => $this->tenant->id,
        'care_plan_task_id' => $waterTask->id,
        'due_at' => $yesterday->setTime($h, 0),
        'status' => 'pending',
    ]));

    foreach ($occurrences->take(2) as $i => $occurrence) {
        $occurrence->update(['status' => 'done']);
        CareTaskResponse::create([
            'tenant_id' => $this->tenant->id,
            'care_task_occurrence_id' => $occurrence->id,
            'responded_at' => $occurrence->due_at->addMinutes(5),
            'data' => ['water_ml' => 250],
            'client_uuid' => 'uuid-' . $i,
        ]);
    }

    $snapshot = app(UrineKpiCalculator::class)->calculateForDate($this->plan, $yesterday);

    expect((float) $snapshot->adherence_percent)->toBe(50.0)
        ->and($snapshot->water_intake_total_ml)->toBe(500)
        ->and($snapshot->missed_tasks_count)->toBe(2);

    // occurrenceهای بی‌پاسخ سررسیدشده الان missed هستند
    expect(CareTaskOccurrence::where('status', 'missed')->count())->toBe(2);
});
