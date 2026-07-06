<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\AlertSeverity;
use App\Models\CarePlan;
use App\Models\ClinicalAlert;
use App\Models\DailyKpiSnapshot;
use App\Models\Task;
use App\Models\UrineLog;
use Carbon\CarbonImmutable;

/**
 * موتور قوانین هشدار و Escalation (فاز ۱۰).
 *
 * Rule 1: امروز < هدف            → پیام هشدار به بیمار (سطح warning)
 * Rule 2: ۲ روز متوالی < هدف     → alert برای تیم درمان (سطح high)
 * Rule 3: ۳ روز متوالی < هدف     → task تماس با اولویت بالا
 * Rule 4: درد شدید + ادرار کم    → high-risk clinical alert (سطح critical)
 */
class AlertRuleEngine
{
    public function evaluateAfterDailySnapshot(DailyKpiSnapshot $snapshot): void
    {
        if ($snapshot->urine_output_achieved) {
            return;
        }

        $plan = CarePlan::find($snapshot->care_plan_id);
        $consecutiveMisses = $this->consecutiveMissDays($plan, CarbonImmutable::parse($snapshot->kpi_date));

        // Rule 1 — هشدار به بیمار (پیام چندزبانه از template: low_urine_warning)
        $this->createAlert($snapshot, 'low_urine_output', AlertSeverity::Warning,
            'خروجی ادرار کمتر از هدف روزانه',
            "مجموع ادرار ثبت‌شده {$snapshot->urine_output_total_ml}ml از هدف {$snapshot->urine_output_target_ml}ml کمتر است.");

        $cfg = config('clinical.escalation');

        // Rule 2 — تیم درمان
        if ($consecutiveMisses >= $cfg['staff_alert_after_consecutive_miss_days']) {
            $this->createAlert($snapshot, 'repeated_low_urine', AlertSeverity::High,
                "کم‌ادراری {$consecutiveMisses} روز متوالی",
                'نیاز به بررسی توسط تیم درمان.');
        }

        // Rule 3 — task تماس
        if ($consecutiveMisses >= $cfg['call_task_after_consecutive_miss_days']) {
            Task::firstOrCreate(
                [
                    'tenant_id' => $snapshot->tenant_id,
                    'contact_id' => $snapshot->contact_id,
                    'type' => 'kpi_escalation',
                    'status' => 'open',
                ],
                [
                    'title' => 'تماس پیگیری: کم‌ادراری مداوم بعد از ESWL',
                    'priority' => 'high',
                    'due_at' => now()->addHours(12),
                    'meta' => ['consecutive_miss_days' => $consecutiveMisses],
                ],
            );
        }

        // Rule 4 — high risk: درد شدید هم‌زمان با کم‌ادراری
        $painThreshold = $cfg['high_risk_pain_level_threshold'];
        $severePainToday = UrineLog::where('care_plan_id', $plan->id)
            ->whereDate('logged_at', $snapshot->kpi_date)
            ->where('pain_level', '>=', $painThreshold)
            ->exists();

        if ($severePainToday) {
            $this->createAlert($snapshot, 'high_risk', AlertSeverity::Critical,
                'بیمار پرریسک: درد شدید + کم‌ادراری',
                'ترکیب درد شدید و خروجی ادرار پایین. اقدام فوری لازم است.');
        }
    }

    private function consecutiveMissDays(CarePlan $plan, CarbonImmutable $upTo): int
    {
        $count = 0;
        $cursor = $upTo;

        while (true) {
            $snap = DailyKpiSnapshot::where('care_plan_id', $plan->id)
                ->where('kpi_date', $cursor->toDateString())
                ->first();

            if ($snap === null || $snap->urine_output_achieved) {
                break;
            }
            $count++;
            $cursor = $cursor->subDay();
        }

        return $count;
    }

    private function createAlert(DailyKpiSnapshot $s, string $type, AlertSeverity $severity, string $title, string $message): void
    {
        $alert = ClinicalAlert::firstOrCreate(
            [
                'tenant_id' => $s->tenant_id,
                'contact_id' => $s->contact_id,
                'care_plan_id' => $s->care_plan_id,
                'alert_type' => $type,
                'status' => 'open',
            ],
            [
                'severity' => $severity->value,
                'title' => $title,
                'message' => $message,
                'triggered_at' => now(),
                'meta' => ['kpi_date' => $s->kpi_date->toDateString()],
            ],
        );

        if ($alert->wasRecentlyCreated) {
            event(new \App\Events\ClinicalAlertTriggered($alert));
        }
    }
}
