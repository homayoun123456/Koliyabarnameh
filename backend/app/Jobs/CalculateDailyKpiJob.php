<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\CarePlan;
use App\Services\AlertRuleEngine;
use App\Services\UrineKpiCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * هر شب 00:15 به‌وقت هر tenant اجرا می‌شود (Scheduler per-tenant-timezone):
 * جمع ادرار دیروز → snapshot → ارزیابی قوانین escalation.
 */
class CalculateDailyKpiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $carePlanId, public string $kpiDate) {
        $this->onQueue('kpi');
    }

    public function handle(UrineKpiCalculator $calculator, AlertRuleEngine $alerts): void
    {
        $plan = CarePlan::withoutGlobalScopes()->find($this->carePlanId);
        if ($plan === null || $plan->status !== 'active') {
            return;
        }

        app()->instance('currentTenantId', $plan->tenant_id);

        $snapshot = $calculator->calculateForDate($plan, CarbonImmutable::parse($this->kpiDate));
        $alerts->evaluateAfterDailySnapshot($snapshot);
    }
}
