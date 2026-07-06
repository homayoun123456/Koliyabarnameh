<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\CarePlan;
use App\Services\Messaging\MessageDispatcher;
use App\Services\UrineKpiCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * هشدار سطح ۱ (ملایم): هر روز ساعت ۱۷ محلی هر tenant اجرا می‌شود؛
 * اگر روند ثبت ادرار روز پایین باشد، پیام یادآوری مصرف مایعات به بیمار می‌رود.
 */
class IntradayUrineCheckJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $tenantId) {
        $this->onQueue('kpi');
    }

    public function handle(UrineKpiCalculator $calculator, MessageDispatcher $dispatcher): void
    {
        app()->instance('currentTenantId', $this->tenantId);
        $now = CarbonImmutable::now();

        CarePlan::where('status', 'active')
            ->with(['contact', 'tenant'])
            ->chunkById(200, function ($plans) use ($calculator, $dispatcher, $now): void {
                foreach ($plans as $plan) {
                    if ($calculator->intradayProgressLow($plan, $now)) {
                        $dispatcher->sendTemplate($plan->contact, 'low_urine_intraday', 'sms');
                    }
                }
            });
    }
}
