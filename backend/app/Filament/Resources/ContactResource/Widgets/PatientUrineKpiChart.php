<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactResource\Widgets;

use App\Models\DailyKpiSnapshot;
use Filament\Widgets\ChartWidget;

/**
 * فاز ۹ — نمودار ۳۰ روز اخیر KPI ادرار یک بیمار
 * (خط حجم روزانه + خط هدف + پایبندی)
 */
class PatientUrineKpiChart extends ChartWidget
{
    public ?int $contactId = null;

    public function getHeading(): string
    {
        return __('روند ۳۰ روزه حجم ادرار و پایبندی');
    }

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $snapshots = DailyKpiSnapshot::where('contact_id', $this->contactId)
            ->orderByDesc('kpi_date')
            ->limit(30)
            ->get()
            ->sortBy('kpi_date')
            ->values();

        return [
            'datasets' => [
                [
                    'label' => __('حجم ادرار (ml)'),
                    'data' => $snapshots->pluck('urine_output_total_ml'),
                    'borderColor' => '#0d9488',
                    'backgroundColor' => 'rgba(13,148,136,.15)',
                    'fill' => true,
                ],
                [
                    'label' => __('هدف (ml)'),
                    'data' => $snapshots->pluck('urine_output_target_ml'),
                    'borderColor' => '#f59e0b',
                    'borderDash' => [6, 4],
                    'pointRadius' => 0,
                ],
                [
                    'label' => __('پایبندی (%)'),
                    'data' => $snapshots->pluck('adherence_percent'),
                    'borderColor' => '#6366f1',
                    'yAxisID' => 'percent',
                ],
            ],
            'labels' => $snapshots->pluck('kpi_date')->map(fn ($d) => $d->format('m-d')),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'percent' => ['position' => 'left', 'min' => 0, 'max' => 100],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
