<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\CarePlan;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * هر ساعت اجرا می‌شود و tenantهایی را که به‌وقت محلی‌شان 00:15 گذشته
 * و KPI دیروزشان محاسبه نشده، پردازش می‌کند + occurrenceهای امروز را می‌سازد.
 * (اجرای per-tenant-timezone بدون نیاز به cron جدا برای هر tenant)
 */
class NightlyKpiSweepJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(\App\Services\OccurrenceGenerator $occurrences): void
    {
        foreach (Tenant::where('is_active', true)->get() as $tenant) {
            $localNow = CarbonImmutable::now($tenant->timezone);
            if ($localNow->format('H') !== '00') {
                continue; // فقط در ساعت ۰۰ محلی هر tenant
            }

            app()->instance('currentTenantId', $tenant->id);
            $yesterday = $localNow->subDay()->toDateString();
            $today = $localNow;

            CarePlan::where('status', 'active')->chunkById(200, function ($plans) use ($yesterday, $today, $occurrences): void {
                foreach ($plans as $plan) {
                    // KPI دیروز → snapshot → قوانین escalation
                    CalculateDailyKpiJob::dispatch($plan->id, $yesterday);
                    // یادآورهای امروز
                    $occurrences->generateForDate($plan, $today);
                }
            });
        }
    }
}
