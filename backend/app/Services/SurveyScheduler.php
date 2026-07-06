<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Event;
use App\Models\Survey;
use App\Models\SurveyRequest;
use Illuminate\Support\Str;

/**
 * فاز ۶ — زمان‌بندی خودکار نظرسنجی.
 * وقتی event مطابق trigger_event یک نظرسنجی فعال باشد (مثلاً eswl_completed)،
 * یک survey_request برای send_after_days روز بعد (پیش‌فرض ۹۰) ساخته می‌شود.
 */
class SurveyScheduler
{
    public function scheduleForEvent(Event $event): void
    {
        if ($event->contact_id === null) {
            return;
        }

        $surveys = Survey::where('trigger_event', $event->name)
            ->where('is_active', true)
            ->get();

        foreach ($surveys as $survey) {
            SurveyRequest::firstOrCreate(
                [
                    'tenant_id' => $event->tenant_id,
                    'survey_id' => $survey->id,
                    'contact_id' => $event->contact_id,
                ],
                [
                    'token' => Str::random(48),
                    'status' => 'scheduled',
                    'scheduled_for' => $event->occurred_at->copy()->addDays($survey->send_after_days),
                ],
            );
        }
    }
}
