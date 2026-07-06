<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\ApiKey;
use App\Models\AvailabilityRule;
use App\Models\Contact;
use App\Models\DailyCapacityLimit;
use App\Models\Doctor;
use App\Models\Event;
use App\Models\ReferralCode;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\UrineLog;
use App\Models\User;
use App\Models\VisitType;
use App\Services\CarePlanFactory;
use App\Services\OccurrenceGenerator;
use App\Services\ReferralAttributor;
use App\Services\UrineKpiCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * فاز ۱۶ — سناریوی کامل دمو برای تحویل:
 * یک کلینیک + super admin + کادر + پزشک با availability + بیماران +
 * care plan فعال با occurrence و ثبت ادرار + referral آماده پاداش.
 *
 * اجرا: php artisan db:seed --class=Database\\Seeders\\DemoSeeder
 * ورود پنل: admin@carepath.local / password
 * API Key دمو: demo-api-key
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleSeeder::class, MessageTemplateSeeder::class]);

        $tenant = Tenant::updateOrCreate(['slug' => 'demo-clinic'], [
            'name' => 'کلینیک دمو سنگ کلیه',
            'default_locale' => 'fa',
            'timezone' => 'Asia/Tehran',
            'cash_rewards_enabled' => false, // تیک سراسری خاموش — override فردی تست می‌شود
            'settings' => [
                'review_link' => 'https://maps.google.com/?cid=demo',
                'invite_landing_url' => 'https://demo-clinic.example.ir/app',
            ],
            'is_active' => true,
        ]);

        app()->instance('currentTenantId', $tenant->id);

        ApiKey::updateOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'demo'],
            ['key_hash' => hash('sha256', 'demo-api-key'), 'is_active' => true],
        );

        // ---- کاربران پنل
        $admin = User::updateOrCreate(['email' => 'admin@carepath.local'], [
            'name' => 'Super Admin', 'password' => 'password', 'is_super_admin' => true,
        ]);
        $admin->assignRole('super_admin');

        $staff = [];
        foreach ([
            ['owner@demo.local', 'مدیر کلینیک', 'owner', null],
            ['doctor@demo.local', 'دکتر رضایی', 'doctor', '+989121000001'],
            ['operator@demo.local', 'اپراتور', 'operator', '+989121000002'],
            ['marketer@demo.local', 'مارکتر', 'marketer', null],
        ] as [$email, $name, $role, $phone]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name, 'password' => 'password', 'phone' => $phone,
            ]);
            $user->assignRole($role);
            TenantUser::updateOrCreate(
                ['tenant_id' => $tenant->id, 'user_id' => $user->id],
                ['role' => $role],
            );
            $staff[$role] = $user;
        }

        // ---- زمان‌بندی: پزشک + نوع ویزیت + قالب هفتگی + سقف روزانه
        $doctor = Doctor::updateOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'دکتر رضایی'],
            ['specialty' => 'اورولوژی', 'user_id' => $staff['doctor']->id, 'is_active' => true],
        );

        $visitType = VisitType::updateOrCreate(
            ['tenant_id' => $tenant->id, 'name' => 'پیگیری بعد از ESWL'],
            ['doctor_id' => $doctor->id, 'duration_minutes' => 15, 'price' => 2500000, 'is_active' => true],
        );

        foreach ([6, 0, 1, 2, 3] as $weekday) { // شنبه تا چهارشنبه
            AvailabilityRule::updateOrCreate(
                ['tenant_id' => $tenant->id, 'doctor_id' => $doctor->id, 'weekday' => $weekday],
                ['start_time' => '09:00', 'end_time' => '13:00', 'is_active' => true],
            );
        }

        DailyCapacityLimit::updateOrCreate(
            ['tenant_id' => $tenant->id, 'doctor_id' => $doctor->id],
            ['max_visits_per_day' => 20, 'effective_from' => now()->toDateString()],
        );

        // ---- بیماران
        $referrer = Contact::updateOrCreate(
            ['tenant_id' => $tenant->id, 'phone' => '+989121234567'],
            [
                'first_name' => 'رضا', 'last_name' => 'محمدی', 'type' => 'patient',
                'locale' => 'fa', 'cash_rewards_enabled' => true, // override فردی روشن
            ],
        );

        $patient = Contact::updateOrCreate(
            ['tenant_id' => $tenant->id, 'phone' => '+989129876543'],
            ['first_name' => 'سارا', 'last_name' => 'احمدی', 'type' => 'patient', 'locale' => 'fa'],
        );

        Contact::updateOrCreate(
            ['tenant_id' => $tenant->id, 'phone' => '+989120001122'],
            ['first_name' => 'Ali', 'last_name' => 'Yilmaz', 'type' => 'lead', 'locale' => 'tr'],
        );

        // ---- referral: رضا معرف ساراست (برای دموی پاداش)
        $code = ReferralCode::where('owner_type', 'contact')->where('owner_id', $referrer->id)->first()
            ?? ReferralCode::generateFor('contact', $referrer->id, $tenant->id);
        app(ReferralAttributor::class)->attribute($patient, $code->code);

        // ---- برنامه مراقبت فعال برای سارا (از مسیر رسمی eswl_completed)
        $event = Event::firstOrCreate(
            ['tenant_id' => $tenant->id, 'idempotency_key' => 'demo_eswl_1'],
            [
                'contact_id' => $patient->id, 'name' => 'eswl_completed',
                'source' => 'demo', 'occurred_at' => now()->subDays(5),
            ],
        );
        $plan = app(CarePlanFactory::class)->createFromEswlCompletion($event);

        // occurrenceهای امروز + ثبت ادرار ۳ روز اخیر + KPI
        if ($plan !== null) {
            app(OccurrenceGenerator::class)->generateForDate($plan, CarbonImmutable::now($tenant->timezone));

            foreach ([3 => [400, 600, 500], 2 => [800, 700, 600], 1 => [300, 400]] as $daysAgo => $volumes) {
                foreach ($volumes as $i => $volume) {
                    UrineLog::firstOrCreate(
                        ['tenant_id' => $tenant->id, 'client_uuid' => "demo-{$daysAgo}-{$i}"],
                        [
                            'contact_id' => $patient->id, 'care_plan_id' => $plan->id,
                            'logged_at' => now()->subDays($daysAgo)->setTime(9 + $i * 3, 0),
                            'volume_ml' => $volume, 'source' => 'demo',
                        ],
                    );
                }
                app(UrineKpiCalculator::class)
                    ->calculateForDate($plan, CarbonImmutable::now($tenant->timezone)->subDays($daysAgo));
            }
        }

        $this->command?->info('دمو آماده شد:');
        $this->command?->info('  پنل: /admin — admin@carepath.local / password');
        $this->command?->info('  API Key دمو: demo-api-key');
        $this->command?->info('  بیمار اپ: 09129876543 (OTP در حالت local در پاسخ برمی‌گردد)');
        $this->command?->info('  کد دعوت رضا: ' . $code->code);
    }
}
