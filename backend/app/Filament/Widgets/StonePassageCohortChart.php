<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\CarePlan;
use App\Models\StonePassageReport;
use Filament\Widgets\ChartWidget;

/**
 * فاز ۱۵ — cohort نتیجه درمان:
 * اولین گزارش دفع سنگ هر برنامه در «هفته چندم بعد از ESWL» رخ داده است.
 */
class StonePassageCohortChart extends ChartWidget
{
    public function getHeading(): string
    {
        return __('Cohort دفع سنگ — هفته بعد از ESWL');
    }

    protected static ?int $sort = 3;

    protected function getData(): array
    {
        $buckets = array_fill(1, 13, 0); // هفته‌های ۱ تا ۱۳ (۹۰ روز)

        StonePassageReport::query()
            ->with('carePlan')
            ->get()
            ->groupBy('care_plan_id')
            ->each(function ($reports) use (&$buckets): void {
                $first = $reports->sortBy('reported_at')->first();
                $plan = $first->carePlan;
                if (! $plan instanceof CarePlan) {
                    return;
                }
                $week = (int) ceil(max(1, $plan->starts_on->diffInDays($first->reported_at)) / 7);
                if ($week >= 1 && $week <= 13) {
                    $buckets[$week]++;
                }
            });

        return [
            'datasets' => [[
                'label' => __('تعداد بیماران با اولین دفع سنگ'),
                'data' => array_values($buckets),
                'backgroundColor' => '#0d9488',
            ]],
            'labels' => array_map(fn ($w) => "هفته $w", array_keys($buckets)),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
