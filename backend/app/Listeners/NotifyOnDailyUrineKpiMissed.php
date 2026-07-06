<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\DailyUrineKpiMissed;
use App\Models\Contact;
use App\Services\Messaging\MessageDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * فاز ۱۰ — اتصال KPI miss به پیام‌رسانی:
 * هشدار سطح ۲ (پایان روز) به زبان خود بیمار با اعداد واقعی.
 */
class NotifyOnDailyUrineKpiMissed implements ShouldQueue
{
    public string $queue = 'alerts';

    public function __construct(private MessageDispatcher $dispatcher) {}

    public function handle(DailyUrineKpiMissed $event): void
    {
        $s = $event->snapshot;
        app()->instance('currentTenantId', $s->tenant_id);

        $contact = Contact::withoutGlobalScopes()->find($s->contact_id);
        if (! $contact) {
            return;
        }

        try {
            $this->dispatcher->sendTemplate($contact, 'low_urine_warning', 'sms', [
                'volume_ml' => $s->urine_output_total_ml,
                'target_ml' => $s->urine_output_target_ml,
            ]);
        } catch (\DomainException $e) {
            // نبود قالب پیام نباید محاسبه KPI (هسته) را بشکند — فقط لاگ
            logger()->warning('kpi missed notification skipped: ' . $e->getMessage(), [
                'snapshot_id' => $s->id,
            ]);
        }
    }
}
