<?php

declare(strict_types=1);

use App\Models\ApiKey;
use App\Models\CarePlanTask;
use App\Models\CareTaskOccurrence;
use App\Models\CareTaskResponse;
use App\Models\Contact;
use App\Models\Event;
use App\Models\Tenant;
use App\Services\CarePlanFactory;

// فاز ۸ — API برنامه مراقبت: pull occurrenceها و پاسخ taskها (با task وابسته)

beforeEach(function () {
    $this->tenant = Tenant::create(['name' => 'Clinic', 'slug' => 'clinic', 'timezone' => 'Asia/Tehran']);
    app()->instance('currentTenantId', $this->tenant->id);

    $this->contact = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000001']);

    $this->plainKey = 'k1';
    ApiKey::create([
        'tenant_id' => $this->tenant->id, 'name' => 's',
        'key_hash' => hash('sha256', $this->plainKey), 'is_active' => true,
    ]);

    // برنامه ۹۰ روزه واقعی از مسیر رسمی: رویداد eswl_completed
    $event = Event::create([
        'tenant_id' => $this->tenant->id,
        'contact_id' => $this->contact->id,
        'name' => 'eswl_completed',
        'occurred_at' => now(),
    ]);
    $this->plan = app(CarePlanFactory::class)->createFromEswlCompletion($event);
});

it('returns today occurrences for the active care plan (generating on demand)', function () {
    $response = $this->getJson(
        '/api/v1/care-plans/current/occurrences?contact_id=' . $this->contact->id,
        ['X-Api-Key' => $this->plainKey],
    );

    $response->assertOk()
        ->assertJsonPath('care_plan.id', $this->plan->id)
        ->assertJsonPath('care_plan.urine_target_ml', 2000);

    $occurrences = $response->json('occurrences');
    expect(count($occurrences))->toBeGreaterThan(0);

    // task وابسته (ورزش) نباید از قبل occurrence داشته باشد
    $types = array_unique(array_column($occurrences, 'task_type'));
    expect($types)->toContain('water_intake')->not->toContain('exercise');
});

it('marks occurrence done on response and spawns the dependent task 20 minutes later', function () {
    $this->getJson('/api/v1/care-plans/current/occurrences?contact_id=' . $this->contact->id,
        ['X-Api-Key' => $this->plainKey]);

    $waterTask = CarePlanTask::where('type', 'water_intake')->first();
    $exerciseTask = CarePlanTask::where('type', 'exercise')->first();
    $occurrence = CareTaskOccurrence::where('care_plan_task_id', $waterTask->id)->first();

    $respondedAt = now();

    $payload = [
        'contact_id' => $this->contact->id,
        'responses' => [[
            'client_uuid' => '11111111-1111-1111-1111-111111111111',
            'occurrence_id' => $occurrence->id,
            'responded_at' => $respondedAt->toIso8601String(),
            'data' => ['water_ml' => 250],
        ]],
    ];

    $this->postJson('/api/v1/care-task-responses', $payload, ['X-Api-Key' => $this->plainKey])
        ->assertStatus(201)
        ->assertJsonPath('results.0.status', 'created')
        ->assertJsonPath('results.0.occurrence_status', 'done');

    // occurrence ورزش دقیقاً ۲۰ دقیقه بعد از پاسخ ساخته شده
    $dependent = CareTaskOccurrence::where('care_plan_task_id', $exerciseTask->id)->first();
    expect($dependent)->not->toBeNull()
        ->and($dependent->due_at->timestamp)->toBe($respondedAt->copy()->addMinutes(20)->timestamp);

    // ارسال دوباره همان batch → duplicate بدون occurrence دوم
    $this->postJson('/api/v1/care-task-responses', $payload, ['X-Api-Key' => $this->plainKey])
        ->assertStatus(201)
        ->assertJsonPath('results.0.status', 'duplicate');

    expect(CareTaskResponse::count())->toBe(1)
        ->and(CareTaskOccurrence::where('care_plan_task_id', $exerciseTask->id)->count())->toBe(1);
});

it('rejects occurrences that belong to another patient', function () {
    $other = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000002']);
    $otherEvent = Event::create([
        'tenant_id' => $this->tenant->id, 'contact_id' => $other->id,
        'name' => 'eswl_completed', 'occurred_at' => now(),
    ]);
    app(CarePlanFactory::class)->createFromEswlCompletion($otherEvent);

    $this->getJson('/api/v1/care-plans/current/occurrences?contact_id=' . $other->id,
        ['X-Api-Key' => $this->plainKey]);

    $otherPlanTask = CarePlanTask::whereHas('plan', fn ($q) => $q->where('contact_id', $other->id))
        ->where('type', 'water_intake')->first();
    $foreignOccurrence = CareTaskOccurrence::where('care_plan_task_id', $otherPlanTask->id)->first();

    $this->postJson('/api/v1/care-task-responses', [
        'contact_id' => $this->contact->id, // بیمار اول به occurrence بیمار دوم پاسخ می‌دهد!
        'responses' => [[
            'client_uuid' => '22222222-2222-2222-2222-222222222222',
            'occurrence_id' => $foreignOccurrence->id,
            'responded_at' => now()->toIso8601String(),
        ]],
    ], ['X-Api-Key' => $this->plainKey])
        ->assertStatus(201)
        ->assertJsonPath('results.0.status', 'not_found');

    expect($foreignOccurrence->fresh()->status)->toBe('pending');
});
