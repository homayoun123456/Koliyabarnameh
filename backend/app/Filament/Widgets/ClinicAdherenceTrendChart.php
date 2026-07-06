<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\DailyKpiSnapshot;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\DB;

/** فاز ۱۵ — روند ۳۰ روزه میانگین پایبندی و حجم ادرار کل کلینیک */
class ClinicAdherenceTrendChart extends ChartWidget
{
    public function getHeading(): string
    {
        return __('روند ۳۰ روزه کلینیک: پایبندی و حجم ادرار');
    }

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $rows = DailyKpiSnapshot::query()
            ->where('kpi_date', '>=', now()->subDays(30)->format('Y-m-d'))
            ->groupBy('kpi_date')
            ->orderBy('kpi_date')
            ->get([
                'kpi_date',
                DB::raw('avg(adherence_percent) as avg_adherence'),
                DB::raw('avg(urine_output_total_ml) as avg_urine'),
            ]);

        return [
            'datasets' => [
                [
                    'label' => __('میانگین پایبندی (%)'),
                    'data' => $rows->map(fn ($r) => round((float) $r->avg_adherence, 1)),
                    'borderColor' => '#6366f1',
                    'yAxisID' => 'percent',
                ],
                [
                    'label' => __('میانگین ادرار (ml)'),
                    'data' => $rows->map(fn ($r) => (int) $r->avg_urine),
                    'borderColor' => '#0d9488',
                ],
            ],
            'labels' => $rows->pluck('kpi_date')->map(fn ($d) => substr((string) $d, 5)),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => ['percent' => ['position' => 'left', 'min' => 0, 'max' => 100]],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
