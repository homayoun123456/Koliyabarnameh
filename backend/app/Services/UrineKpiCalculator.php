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

        // فاز ۹ — پایبندی واقعی: occurrenceهای سررسیدشده‌ی بی‌پاسخ روز → missed،
        // سپس نسبت done به کل occurrenceهای روز
        $occurrenceStats = $this->resolveOccurrenceStats($plan, $dayStart, $dayEnd);

        $snapshot = DailyKpiSnapshot::updateOrCreate(
            ['care_plan_id' => $plan->id, 'kpi_date' => $localDate->toDateString()],
            [
                'tenant_id' => $plan->tenant_id,
                'contact_id' => $plan->contact_id,
                'water_intake_total_ml' => $this->waterIntakeTotal($plan, $dayStart, $dayEnd),
                'urine_output_total_ml' => $total,
                'urine_output_target_ml' => $target,
                'urine_output_achieved' => $achieved,
                'adherence_percent' => $occurrenceStats['adherence_percent'],
                'missed_tasks_count' => $occurrenceStats['missed'],
            ],
        );

        event($achieved
            ? new \App\Events\DailyUrineKpiCalculated($snapshot)
            : new \App\Events\DailyUrineKpiMissed($snapshot));

        return $snapshot;
    }

    /**
     * @return array{adherence_percent: ?float, missed: int}
     */
    private function resolveOccurrenceStats(CarePlan $plan, CarbonImmutable $dayStartUtc, CarbonImmutable $dayEndUtc): array
    {
        $base = \App\Models\CareTaskOccurrence::withoutGlobalScopes()
            ->whereHas('task', fn ($q) => $q->withoutGlobalScopes()->where('care_plan_id', $plan->id))
            ->whereBetween('due_at', [$dayStartUtc, $dayEndUtc]);

        // occurrenceهای سررسیدشده‌ی بی‌پاسخ → missed (مسئولیت اجرای شبانه)
        (clone $base)->where('status', 'pending')
            ->where('due_at', '<', now())
            ->update(['status' => 'missed']);

        $total = (clone $base)->count();
        $done = (clone $base)->where('status', 'done')->count();
        $missed = (clone $base)->where('status', 'missed')->count();

        return [
            'adherence_percent' => $total > 0 ? round($done / $total * 100, 2) : null,
            'missed' => $missed,
        ];
    }

    /** جمع آب ثبت‌شده روز از پاسخ‌های taskهای water_intake (data.water_ml) */
    private function waterIntakeTotal(CarePlan $plan, CarbonImmutable $dayStartUtc, CarbonImmutable $dayEndUtc): int
    {
        return (int) \App\Models\CareTaskResponse::withoutGlobalScopes()
            ->whereBetween('responded_at', [$dayStartUtc, $dayEndUtc])
            ->whereHas('occurrence', fn ($q) => $q->withoutGlobalScopes()
                ->whereHas('task', fn ($t) => $t->withoutGlobalScopes()
                    ->where('care_plan_id', $plan->id)
                    ->where('type', 'water_intake')))
            ->get()
            ->sum(fn ($r) => (int) data_get($r->data, 'water_ml', 0));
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
