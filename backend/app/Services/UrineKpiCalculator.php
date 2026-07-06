<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CarePlan;
use App\Models\DailyKpiSnapshot;
use App\Models\UrineLog;
use Carbon\CarbonImmutable;

/**
 * محاسبه KPI حجم ادرار روزانه.
 * هدف بالینی: حداقل ۲۰۰۰ml در ۲۴ ساعت (قابل تنظیم per care plan).
 * روز بر اساس timezone محلی tenant تعریف می‌شود، لاگ‌ها UTC ذخیره شده‌اند.
 */
class UrineKpiCalculator
{
    public function calculateForDate(CarePlan $plan, CarbonImmutable $localDate): DailyKpiSnapshot
    {
        $tz = $plan->tenant->timezone ?? 'UTC';
        $dayStart = $localDate->setTimezone($tz)->startOfDay()->utc();
        $dayEnd = $localDate->setTimezone($tz)->endOfDay()->utc();

        $total = (int) UrineLog::where('care_plan_id', $plan->id)
            ->whereBetween('logged_at', [$dayStart, $dayEnd])
            ->sum('volume_ml');

        $target = (int) ($plan->urine_target_ml ?: config('clinical.urine_output_daily_target_ml', 2000));
        $achieved = $total >= $target;

        $snapshot = DailyKpiSnapshot::updateOrCreate(
            ['care_plan_id' => $plan->id, 'kpi_date' => $localDate->toDateString()],
            [
                'tenant_id' => $plan->tenant_id,
                'contact_id' => $plan->contact_id,
                'urine_output_total_ml' => $total,
                'urine_output_target_ml' => $target,
                'urine_output_achieved' => $achieved,
            ],
        );

        event($achieved
            ? new \App\Events\DailyUrineKpiCalculated($snapshot)
            : new \App\Events\DailyUrineKpiMissed($snapshot));

        return $snapshot;
    }

    /**
     * چک میان‌روز (مثلاً ساعت ۱۷ محلی): اگر روند روز پایین است،
     * هشدار ملایم سطح ۱ به بیمار ارسال شود.
     */
    public function intradayProgressLow(CarePlan $plan, CarbonImmutable $now, float $expectedRatio = 0.6): bool
    {
        $tz = $plan->tenant->timezone ?? 'UTC';
        $local = $now->setTimezone($tz);
        $dayStart = $local->startOfDay()->utc();

        $total = (int) UrineLog::where('care_plan_id', $plan->id)
            ->whereBetween('logged_at', [$dayStart, $now->utc()])
            ->sum('volume_ml');

        $target = (int) ($plan->urine_target_ml ?: 2000);
        $elapsedRatio = $local->diffInMinutes($local->copy()->startOfDay()) / 1440;

        return $total < ($target * $elapsedRatio * $expectedRatio);
    }
}
