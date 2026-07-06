<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Models\CarePlan;
use App\Models\ClinicalAlert;
use App\Models\StonePassageReport;

/**
 * فاز ۱۵ — گزارش ۹۰ روزه هر بیمار:
 * پایبندی، روند KPI ادرار، هشدارها و نتیجه (دفع سنگ).
 * خروجی آرایه — قابل رندر در پنل، PDF یا export.
 */
class NinetyDayReportBuilder
{
    public function build(CarePlan $plan): array
    {
        $snapshots = $plan->kpiSnapshots()->orderBy('kpi_date')->get();
        $totalDays = max(1, $snapshots->count());
        $achievedDays = $snapshots->where('urine_output_achieved', true)->count();

        return [
            'patient' => $plan->contact?->only(['id', 'first_name', 'last_name']),
            'period' => ['from' => $plan->starts_on->toDateString(), 'to' => $plan->ends_on->toDateString()],
            'urine_kpi' => [
                'target_ml' => $plan->urine_target_ml,
                'days_tracked' => $totalDays,
                'days_achieved' => $achievedDays,
                'achievement_rate_pct' => round($achievedDays / $totalDays * 100, 1),
                'avg_daily_output_ml' => (int) round($snapshots->avg('urine_output_total_ml') ?? 0),
                'daily_series' => $snapshots->map(fn ($s) => [
                    'date' => $s->kpi_date->toDateString(),
                    'total_ml' => $s->urine_output_total_ml,
                    'achieved' => $s->urine_output_achieved,
                ]),
            ],
            'adherence' => [
                'avg_percent' => round((float) ($snapshots->avg('adherence_percent') ?? 0), 1),
            ],
            'alerts' => [
                'total' => ClinicalAlert::where('care_plan_id', $plan->id)->count(),
                'high_or_critical' => ClinicalAlert::where('care_plan_id', $plan->id)
                    ->whereIn('severity', ['high', 'critical'])->count(),
            ],
            'outcome' => [
                'stone_passage_reported' => StonePassageReport::where('care_plan_id', $plan->id)->exists(),
                'first_passage_at' => StonePassageReport::where('care_plan_id', $plan->id)
                    ->orderBy('reported_at')->value('reported_at'),
            ],
        ];
    }
}
