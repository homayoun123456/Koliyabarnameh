<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CarePlan;
use App\Models\CareTaskOccurrence;
use Carbon\CarbonImmutable;

/**
 * تولید occurrenceهای روز بعد برای هر care plan فعال (Cron شبانه).
 *
 * - hourly_wake: هر ساعت در بازه بیداری بیمار
 * - daily: یک نوبت در روز (۲۰:۰۰ محلی)
 * - taskهای وابسته (مثل ورزش ۲۰ دقیقه بعد از آب): occurrence از قبل ساخته نمی‌شود؛
 *   وقتی بیمار پاسخ task مادر را ثبت کرد، occurrence وابسته on-demand ساخته می‌شود
 *   (متد spawnDependent). اپ Flutter نیز همین منطق را آفلاین اجرا می‌کند.
 */
class OccurrenceGenerator
{
    public function generateForDate(CarePlan $plan, CarbonImmutable $localDate): int
    {
        $tz = $plan->tenant->timezone ?? 'UTC';
        if ($localDate->lt($plan->starts_on) || $localDate->gt($plan->ends_on)) {
            return 0;
        }

        $window = $plan->wakeWindow ?? null;
        $wake = $localDate->setTimezone($tz)->setTimeFromTimeString($window->wake_time ?? '07:00');
        $sleep = $localDate->setTimezone($tz)->setTimeFromTimeString($window->sleep_time ?? '23:00');

        $count = 0;

        foreach ($plan->tasks()->where('is_active', true)->whereNull('depends_on_task_id')->get() as $task) {
            $dueTimes = match ($task->recurrence) {
                'hourly_wake' => $this->hourlyBetween($wake, $sleep),
                'daily' => [$localDate->setTimezone($tz)->setTime(20, 0)],
                'once' => [], // فقط دستی/رویدادی
                default => [],
            };

            foreach ($dueTimes as $due) {
                CareTaskOccurrence::firstOrCreate([
                    'tenant_id' => $plan->tenant_id,
                    'care_plan_task_id' => $task->id,
                    'due_at' => $due->utc(),
                ], ['status' => 'pending']);
                $count++;
            }
        }

        return $count;
    }

    /** ساخت occurrence وابسته بعد از پاسخ task مادر (مثلاً ورزش ۲۰ دقیقه بعد از آب) */
    public function spawnDependent(int $parentTaskId, CarbonImmutable $respondedAt): void
    {
        $dependents = \App\Models\CarePlanTask::where('depends_on_task_id', $parentTaskId)
            ->where('is_active', true)
            ->get();

        foreach ($dependents as $task) {
            CareTaskOccurrence::firstOrCreate([
                'tenant_id' => $task->tenant_id,
                'care_plan_task_id' => $task->id,
                'due_at' => $respondedAt->addMinutes($task->delay_after_dependency_minutes ?? 20)->utc(),
            ], ['status' => 'pending']);
        }
    }

    /** @return CarbonImmutable[] */
    private function hourlyBetween(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $times = [];
        for ($t = $from; $t->lte($to); $t = $t->addHour()) {
            $times[] = $t;
        }

        return $times;
    }
}
