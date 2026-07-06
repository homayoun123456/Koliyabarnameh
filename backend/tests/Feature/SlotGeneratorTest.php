<?php

declare(strict_types=1);

use App\Models\AvailabilityRule;
use App\Models\DailyCapacityLimit;
use App\Models\Doctor;
use App\Models\Tenant;
use App\Models\VisitType;
use App\Services\SlotGenerator;
use Carbon\Carbon;

beforeEach(function () {
    $this->tenant = Tenant::create(['name' => 'C', 'slug' => 'c', 'timezone' => 'Asia/Tehran']);
    app()->instance('currentTenantId', $this->tenant->id);

    $this->doctor = Doctor::create(['tenant_id' => $this->tenant->id, 'name' => 'دکتر الف']);
    $this->visitType = VisitType::create([
        'tenant_id' => $this->tenant->id, 'name' => 'ویزیت', 'duration_minutes' => 15, 'buffer_minutes' => 0,
    ]);

    // شنبه‌ها ۱۶ تا ۱۸
    $this->date = Carbon::parse('next saturday');
    AvailabilityRule::create([
        'tenant_id' => $this->tenant->id, 'doctor_id' => $this->doctor->id,
        'weekday' => $this->date->dayOfWeek, 'start_time' => '16:00', 'end_time' => '18:00', 'is_active' => true,
    ]);
});

it('generates 8 slots of 15 minutes for a 2-hour window', function () {
    $slots = app(SlotGenerator::class)->availableSlots($this->doctor, $this->visitType, $this->date, 'Asia/Tehran');
    expect($slots)->toHaveCount(8);
});

it('respects daily capacity cap independent of open slots', function () {
    DailyCapacityLimit::create([
        'tenant_id' => $this->tenant->id, 'doctor_id' => $this->doctor->id,
        'max_visits_per_day' => 3, 'effective_from' => now()->subYear()->toDateString(),
    ]);

    $slots = app(SlotGenerator::class)->availableSlots($this->doctor, $this->visitType, $this->date, 'Asia/Tehran');
    expect($slots)->toHaveCount(3); // سقف روزانه، نه ۸
});

it('prevents double-booking with atomic hold', function () {
    $generator = app(SlotGenerator::class);
    $slots = $generator->availableSlots($this->doctor, $this->visitType, $this->date, 'Asia/Tehran');
    $contact = \App\Models\Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989121111111']);
    $contact2 = \App\Models\Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989122222222']);

    $generator->holdSlot($this->doctor, $this->visitType, $contact->id, $slots[0]['starts_at']);

    expect(fn () => $generator->holdSlot($this->doctor, $this->visitType, $contact2->id, $slots[0]['starts_at']))
        ->toThrow(DomainException::class, 'slot_already_taken');
});
