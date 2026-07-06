<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CarePlan;
use App\Models\CarePlanTask;
use App\Models\Event;
use App\Models\PatientWakeWindow;

/**
 * فاز ۸ — ساخت خودکار برنامه مراقبت ۹۰ روزه بعد از تکمیل ESWL.
 *
 * نکته حیاتی: نرم‌افزار توصیه پزشکی «نمی‌سازد».
 * متن دستورات، templateهای تعریف‌شده توسط پزشک/کلینیک است؛
 * سیستم فقط زمان‌بندی، یادآوری، ثبت، محاسبه و escalation می‌کند.
 */
class CarePlanFactory
{
    public function createFromEswlCompletion(Event $event): ?CarePlan
    {
        if ($event->name !== 'eswl_completed' || $event->contact_id === null) {
            return null;
        }

        // جلوگیری از ساخت تکراری برای همان درمان
        $existing = CarePlan::where('contact_id', $event->contact_id)
            ->where('status', 'active')
            ->first();
        if ($existing) {
            return $existing;
        }

        $starts = $event->occurred_at->copy()->startOfDay();
        $duration = (int) config('clinical.care_plan_default_duration_days', 90);

        $plan = CarePlan::create([
            'tenant_id' => $event->tenant_id,
            'contact_id' => $event->contact_id,
            'name' => 'Post-ESWL 90-day plan',
            'starts_on' => $starts,
            'ends_on' => $starts->copy()->addDays($duration),
            'urine_target_ml' => config('clinical.urine_output_daily_target_ml', 2000),
            'status' => 'active',
        ]);

        PatientWakeWindow::create([
            'tenant_id' => $plan->tenant_id,
            'care_plan_id' => $plan->id,
            'wake_time' => '07:00',
            'sleep_time' => '23:00',
        ]);

        // قالب پیش‌فرض taskها — متن‌ها بعداً توسط پزشک در پنل قابل ویرایش‌اند
        $water = CarePlanTask::create([
            'tenant_id' => $plan->tenant_id,
            'care_plan_id' => $plan->id,
            'type' => 'water_intake',
            'title' => 'نوشیدن آب',
            'instructions' => 'در ساعات بیداری، هر ساعت یک لیوان آب بنوشید و ثبت کنید.',
            'recurrence' => 'hourly_wake',
        ]);

        CarePlanTask::create([
            'tenant_id' => $plan->tenant_id,
            'care_plan_id' => $plan->id,
            'type' => 'exercise',
            'title' => 'فعالیت بدنی بعد از آب',
            'instructions' => 'طبق دستور پزشک، ۲۰ دقیقه بعد از نوشیدن آب حرکت/فعالیت سبک انجام دهید.',
            'recurrence' => 'hourly_wake',
            'depends_on_task_id' => $water->id,
            'delay_after_dependency_minutes' => 20, // «۲۰ دقیقه بعد از ثبت آب»
        ]);

        foreach ([
            ['log_urine', 'ثبت حجم ادرار', 'هر بار ادرار، حجم آن را به میلی‌لیتر ثبت کنید.', 'hourly_wake'],
            ['log_pain', 'ثبت درد', 'در صورت درد، شدت آن را از ۰ تا ۱۰ ثبت کنید.', 'daily'],
            ['log_symptoms', 'ثبت علائم هشدار', 'تب، خون در ادرار یا سوزش را ثبت کنید.', 'daily'],
            ['stone_photo', 'عکس سنگ دفع‌شده', 'در صورت دفع سنگ، عکس آن را بارگذاری کنید.', 'once'],
        ] as [$type, $title, $instructions, $recurrence]) {
            CarePlanTask::create([
                'tenant_id' => $plan->tenant_id,
                'care_plan_id' => $plan->id,
                'type' => $type,
                'title' => $title,
                'instructions' => $instructions,
                'recurrence' => $recurrence,
            ]);
        }

        return $plan;
    }
}
