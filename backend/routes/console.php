<?php

use App\Jobs\ExpireHeldAppointmentsJob;
use App\Jobs\IntradayUrineCheckJob;
use App\Jobs\NightlyKpiSweepJob;
use App\Jobs\SendAppointmentRemindersJob;
use App\Jobs\SendDueSurveysJob;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schedule;

// زمان‌بندی مرکزی سیستم (Laravel 11 Scheduler)

// هر ۵ دقیقه: آزادسازی holdهای منقضی رزرو
Schedule::job(new ExpireHeldAppointmentsJob())->everyFiveMinutes();

// هر ۱۵ دقیقه: یادآور ویزیت ۲۴h/۲h + ارسال نظرسنجی‌های سررسیدشده
Schedule::job(new SendAppointmentRemindersJob())->everyFifteenMinutes();
Schedule::job(new SendDueSurveysJob())->everyFifteenMinutes();

// هر ۵ دقیقه: اجرای کمپین‌های گروهی زمان‌بندی‌شده
Schedule::job(new \App\Jobs\SendScheduledBroadcastsJob())->everyFiveMinutes();

// هر ساعت: KPI شبانه per-tenant-timezone + تولید occurrenceهای روز
Schedule::job(new NightlyKpiSweepJob())->hourly();

// هر ساعت: چک میان‌روز ادرار — فقط برای tenantهایی که ساعت محلی‌شان ۱۷ است
Schedule::call(function (): void {
    foreach (Tenant::where('is_active', true)->get() as $tenant) {
        if (CarbonImmutable::now($tenant->timezone)->format('H') === '17') {
            IntradayUrineCheckJob::dispatch($tenant->id);
        }
    }
})->hourly();
