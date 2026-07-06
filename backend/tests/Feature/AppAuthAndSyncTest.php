<?php

declare(strict_types=1);

use App\Models\ApiKey;
use App\Models\Contact;
use App\Models\Event;
use App\Models\StonePassageReport;
use App\Models\Tenant;
use App\Services\CarePlanFactory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// فاز ۱۲ — ورود OTP اپ + مسیرهای sanctum (occurrences/عکس سنگ/علائم)

beforeEach(function () {
    $this->tenant = Tenant::create(['name' => 'Clinic', 'slug' => 'clinic']);
    app()->instance('currentTenantId', $this->tenant->id);

    $this->contact = Contact::create([
        'tenant_id' => $this->tenant->id, 'phone' => '+989121234567', 'first_name' => 'رضا',
    ]);

    $this->plainKey = 'app-key';
    ApiKey::create([
        'tenant_id' => $this->tenant->id, 'name' => 'app',
        'key_hash' => hash('sha256', $this->plainKey), 'is_active' => true,
    ]);
});

function loginApp($test): string
{
    $otp = $test->postJson('/api/v1/app/otp/request', ['phone' => '09121234567'],
        ['X-Api-Key' => $test->plainKey])->assertOk()->json('debug_code');

    return $test->postJson('/api/v1/app/otp/verify', [
        'phone' => '09121234567',
        'code' => $otp,
        'device_uuid' => 'dev-123',
        'platform' => 'android',
        'push_token' => 'fcm-token-1',
    ], ['X-Api-Key' => $test->plainKey])->assertOk()->json('token');
}

it('logs in with phone otp and returns a sanctum token bound to the contact', function () {
    $token = loginApp($this);

    expect($token)->not->toBeEmpty()
        ->and(\App\Models\ContactDevice::withoutGlobalScopes()->where('device_uuid', 'dev-123')
            ->where('push_token', 'fcm-token-1')->exists())->toBeTrue();

    $this->getJson('/api/v1/app/me', ['Authorization' => "Bearer $token"])
        ->assertOk()
        ->assertJsonPath('contact_id', $this->contact->id);
});

it('rejects otp login for unknown phone numbers', function () {
    $this->postJson('/api/v1/app/otp/request', ['phone' => '09999999999'],
        ['X-Api-Key' => $this->plainKey])->assertNotFound();
});

it('rejects wrong otp codes', function () {
    $this->postJson('/api/v1/app/otp/request', ['phone' => '09121234567'],
        ['X-Api-Key' => $this->plainKey])->assertOk();

    $this->postJson('/api/v1/app/otp/verify', [
        'phone' => '09121234567', 'code' => '000000', 'device_uuid' => 'dev-1',
    ], ['X-Api-Key' => $this->plainKey])->assertStatus(422);
});

it('serves occurrences and referral code with the app token (contact from token)', function () {
    Event::create([
        'tenant_id' => $this->tenant->id, 'contact_id' => $this->contact->id,
        'name' => 'eswl_completed', 'occurred_at' => now(),
    ]);
    app(CarePlanFactory::class)->createFromEswlCompletion(Event::first());

    $token = loginApp($this);
    $headers = ['Authorization' => "Bearer $token"];

    $this->getJson('/api/v1/app/occurrences', $headers)
        ->assertOk()
        ->assertJsonPath('care_plan.urine_target_ml', 2000);

    $this->getJson('/api/v1/app/referral-code', $headers)
        ->assertOk()
        ->assertJsonStructure(['code', 'invite_link', 'points_balance']);
});

it('uploads a stone photo idempotently and records the report', function () {
    Storage::fake('local');
    Event::create([
        'tenant_id' => $this->tenant->id, 'contact_id' => $this->contact->id,
        'name' => 'eswl_completed', 'occurred_at' => now(),
    ]);
    app(CarePlanFactory::class)->createFromEswlCompletion(Event::first());

    $token = loginApp($this);
    $payload = [
        'image' => UploadedFile::fake()->image('stone.jpg'),
        'client_uuid' => '33333333-3333-3333-3333-333333333333',
        'description' => 'سنگ دفع شد',
    ];

    $this->post('/api/v1/app/stone-photos', $payload,
        ['Authorization' => "Bearer $token", 'Accept' => 'application/json'])
        ->assertStatus(201);

    $this->post('/api/v1/app/stone-photos', [
        'image' => UploadedFile::fake()->image('stone2.jpg'),
        'client_uuid' => '33333333-3333-3333-3333-333333333333',
    ], ['Authorization' => "Bearer $token", 'Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('status', 'duplicate');

    expect(StonePassageReport::withoutGlobalScopes()->count())->toBe(1);
});

it('creates a high alert for severe symptoms reported from the app', function () {
    $token = loginApp($this);

    $this->postJson('/api/v1/app/symptom-reports', [
        'client_uuid' => '44444444-4444-4444-4444-444444444444',
        'pain_level' => 9,
        'has_blood' => true,
    ], ['Authorization' => "Bearer $token"])->assertStatus(201);

    expect(\App\Models\ClinicalAlert::withoutGlobalScopes()
        ->where('alert_type', 'warning_symptoms')->where('severity', 'high')->exists())->toBeTrue();
});
