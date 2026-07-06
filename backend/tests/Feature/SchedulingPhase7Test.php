<?php

declare(strict_types=1);

use App\Jobs\SendAppointmentRemindersJob;
use App\Models\ApiKey;
use App\Models\Appointment;
use App\Models\AppointmentWaitlist;
use App\Models\Contact;
use App\Models\Doctor;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Models\Tenant;
use App\Models\VisitType;

// فاز ۷ — waitlist offer هنگام کنسلی + ضدتکرار یادآورها

beforeEach(function () {
    $this->tenant = Tenant::create(['name' => 'Clinic', 'slug' => 'clinic', 'timezone' => 'Asia/Tehran']);
    app()->instance('currentTenantId', $this->tenant->id);

    $this->doctor = Doctor::create(['tenant_id' => $this->tenant->id, 'name' => 'دکتر رضایی']);
    $this->visitType = VisitType::create([
        'tenant_id' => $this->tenant->id, 'name' => 'پیگیری', 'duration_minutes' => 15,
    ]);
    $this->patient = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000001']);
    $this->waiter = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000002']);

    $this->plainKey = 'k1';
    ApiKey::create([
        'tenant_id' => $this->tenant->id, 'name' => 's',
        'key_hash' => hash('sha256', $this->plainKey), 'is_active' => true,
    ]);

    foreach (['waitlist_slot_freed', 'visit_reminder_24h', 'visit_reminder_2h'] as $key) {
        MessageTemplate::create([
            'key' => $key, 'channel' => 'sms', 'locale' => 'fa',
            'body' => $key . ' {slot_time} {doctor}',
        ]);
    }
});

function makeBookedAppointment($test, array $attrs = []): Appointment
{
    return Appointment::create(array_merge([
        'tenant_id' => $test->tenant->id,
        'contact_id' => $test->patient->id,
        'doctor_id' => $test->doctor->id,
        'visit_type_id' => $test->visitType->id,
        'starts_at' => now()->addDays(2)->setTime(10, 0),
        'ends_at' => now()->addDays(2)->setTime(10, 15),
        'status' => 'booked',
    ], $attrs));
}

it('offers the freed slot to the first matching waitlist entry on cancel', function () {
    $appointment = makeBookedAppointment($this);

    $matching = AppointmentWaitlist::create([
        'tenant_id' => $this->tenant->id,
        'doctor_id' => $this->doctor->id,
        'contact_id' => $this->waiter->id,
        'preferred_from' => now()->toDateString(),
        'preferred_to' => now()->addDays(10)->toDateString(),
        'status' => 'waiting',
    ]);

    // ثبت دوم دیرتر — نباید انتخاب شود
    AppointmentWaitlist::create([
        'tenant_id' => $this->tenant->id,
        'doctor_id' => $this->doctor->id,
        'contact_id' => $this->patient->id,
        'status' => 'waiting',
        'created_at' => now()->addMinute(),
    ]);

    $this->postJson("/api/v1/appointments/{$appointment->id}/cancel", [], ['X-Api-Key' => $this->plainKey])
        ->assertOk()
        ->assertJsonPath('waitlist_offered_to', $this->waiter->id);

    expect($matching->fresh()->status)->toBe('offered')
        ->and($matching->fresh()->notified_at)->not->toBeNull()
        ->and(Message::withoutGlobalScopes()->where('contact_id', $this->waiter->id)
            ->where('template_key', 'waitlist_slot_freed')->exists())->toBeTrue();
});

it('skips waitlist entries whose preferred range does not cover the freed slot', function () {
    $appointment = makeBookedAppointment($this);

    AppointmentWaitlist::create([
        'tenant_id' => $this->tenant->id,
        'doctor_id' => $this->doctor->id,
        'contact_id' => $this->waiter->id,
        'preferred_from' => now()->addDays(20)->toDateString(), // بازه‌اش نمی‌خورد
        'status' => 'waiting',
    ]);

    $this->postJson("/api/v1/appointments/{$appointment->id}/cancel", [], ['X-Api-Key' => $this->plainKey])
        ->assertOk()
        ->assertJsonPath('waitlist_offered_to', null);
});

it('sends each visit reminder only once (reminded_24h / reminded_2h flags)', function () {
    $appointment = makeBookedAppointment($this, [
        'starts_at' => now()->addHours(10),
        'ends_at' => now()->addHours(10)->addMinutes(15),
    ]);

    (new SendAppointmentRemindersJob())->handle(app(\App\Services\Messaging\MessageDispatcher::class));
    (new SendAppointmentRemindersJob())->handle(app(\App\Services\Messaging\MessageDispatcher::class));

    expect(Message::withoutGlobalScopes()->where('template_key', 'visit_reminder_24h')->count())->toBe(1)
        ->and($appointment->fresh()->reminded_24h)->toBeTrue()
        ->and($appointment->fresh()->reminded_2h)->toBeFalse(); // هنوز به پنجره ۲ ساعت نرسیده

    // نزدیک‌تر شدن به ویزیت → یادآور ۲ ساعته هم فقط یک بار
    $appointment->update(['starts_at' => now()->addHour(), 'ends_at' => now()->addHour()->addMinutes(15)]);

    (new SendAppointmentRemindersJob())->handle(app(\App\Services\Messaging\MessageDispatcher::class));
    (new SendAppointmentRemindersJob())->handle(app(\App\Services\Messaging\MessageDispatcher::class));

    expect(Message::withoutGlobalScopes()->where('template_key', 'visit_reminder_2h')->count())->toBe(1)
        ->and($appointment->fresh()->reminded_2h)->toBeTrue();
});
