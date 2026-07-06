<?php

declare(strict_types=1);

use App\Enums\AlertSeverity;
use App\Events\ClinicalAlertTriggered;
use App\Listeners\NotifyOnClinicalAlert;
use App\Models\ClinicalAlert;
use App\Models\Contact;
use App\Models\DirectMessage;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use App\Services\Messaging\Contracts\SmsDriver;

// فاز ۱۰ — پیامک به کادر درمان (doctor/operator) برای هشدار high/critical

beforeEach(function () {
    $this->tenant = Tenant::create(['name' => 'Clinic', 'slug' => 'clinic']);
    app()->instance('currentTenantId', $this->tenant->id);

    $this->contact = Contact::create(['tenant_id' => $this->tenant->id, 'phone' => '+989120000001']);

    foreach ([
        ['doctor', '+989121111111'],
        ['operator', '+989122222222'],
        ['marketer', '+989123333333'], // نباید پیامک هشدار بگیرد
    ] as $i => [$role, $phone]) {
        $user = User::create([
            'name' => $role, 'email' => "$role@clinic.test",
            'phone' => $phone, 'password' => 'secret-password',
        ]);
        TenantUser::create(['tenant_id' => $this->tenant->id, 'user_id' => $user->id, 'role' => $role]);
    }
});

function makeAlert($test, string $severity): ClinicalAlert
{
    return ClinicalAlert::create([
        'tenant_id' => $test->tenant->id,
        'contact_id' => $test->contact->id,
        'alert_type' => 'high_risk',
        'severity' => $severity,
        'title' => 'بیمار پرریسک',
        'message' => 'کم‌ادراری و درد شدید',
        'status' => 'open',
        'triggered_at' => now(),
    ]);
}

it('sends sms to doctor and operator (not marketer) on critical alert plus inbox message', function () {
    $sent = [];
    $fake = new class($sent) implements SmsDriver {
        public function __construct(public array &$sent) {}

        public function send(string $to, string $body): array
        {
            $this->sent[] = $to;

            return ['provider_message_id' => 'x'];
        }

        public function name(): string
        {
            return 'fake';
        }
    };
    app()->instance(SmsDriver::class, $fake);

    $alert = makeAlert($this, AlertSeverity::Critical->value);
    app(NotifyOnClinicalAlert::class)->handle(new ClinicalAlertTriggered($alert));

    expect($fake->sent)->toContain('+989121111111')
        ->toContain('+989122222222')
        ->not->toContain('+989123333333')
        ->and(DirectMessage::withoutGlobalScopes()->count())->toBe(1);
});

it('does nothing for warning-level alerts', function () {
    $alert = makeAlert($this, AlertSeverity::Warning->value);
    app(NotifyOnClinicalAlert::class)->handle(new ClinicalAlertTriggered($alert));

    expect(DirectMessage::withoutGlobalScopes()->count())->toBe(0);
});
