<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Event;
use App\Services\RewardEngine;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * روتر دامنه: هر event ثبت‌شده را به موتورهای مربوطه می‌فرستد.
 * فعلاً: RewardEngine (پاداش referral). در فازهای بعد: JourneyEngine، SurveyScheduler.
 */
class ProcessDomainEventJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $eventId) {}

    public function handle(
        RewardEngine $rewards,
        \App\Services\SurveyScheduler $surveys,
        \App\Services\CarePlanFactory $carePlans,
    ): void {
        $event = Event::withoutGlobalScopes()->find($this->eventId);
        if (! $event) {
            return;
        }

        app()->instance('currentTenantId', $event->tenant_id);

        // ماژول M — پاداش‌های referral کاربر به کاربر (نصب/ثبت‌نام/خرید/رزرو/ESWL)
        $rewards->handleQualifyingEvent($event);

        // فاز ۱۴.۵ — کمیسیون افیلیت‌های حرفه‌ای (pending تا تأیید ادمین)
        app(\App\Services\AffiliateCommissionEngine::class)->handleQualifyingEvent($event);

        // فاز ۶ — زمان‌بندی نظرسنجی (مثلاً ۹۰ روز بعد از eswl_completed)
        $surveys->scheduleForEvent($event);

        // فاز ۸ — ساخت خودکار برنامه مراقبت ۹۰ روزه
        if ($event->name === 'eswl_completed') {
            $carePlans->createFromEswlCompletion($event);
        }
    }
}
