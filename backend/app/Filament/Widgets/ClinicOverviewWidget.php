<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Models\Appointment;
use App\Models\CarePlan;
use App\Models\ClinicalAlert;
use App\Models\DailyKpiSnapshot;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** فاز ۱۵ — کارت‌های بالای داشبورد مدیر/پزشک */
class ClinicOverviewWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $yesterday = now()->subDay()->toDateString();

        $activePlans = CarePlan::where('status', 'active')->count();
        $kpiMissed = DailyKpiSnapshot::where('kpi_date', $yesterday)
            ->where('urine_output_achieved', false)->count();
        $openCritical = ClinicalAlert::where('status', 'open')
            ->whereIn('severity', ['high', 'critical'])->count();
        $todayVisits = Appointment::whereIn('status', ['booked', 'confirmed'])
            ->whereDate('starts_at', today())->count();

        return [
            Stat::make(__('برنامه‌های مراقبت فعال'), $activePlans),
            Stat::make(__('KPI ادرار دیروز — محقق‌نشده'), $kpiMissed)
                ->color($kpiMissed > 0 ? 'warning' : 'success'),
            Stat::make(__('هشدارهای باز پرریسک'), $openCritical)
                ->color($openCritical > 0 ? 'danger' : 'success'),
            Stat::make(__('ویزیت‌های امروز'), $todayVisits),
        ];
    }
}
