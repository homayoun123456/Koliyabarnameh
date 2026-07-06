<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\AlertSeverity;
use App\Events\ClinicalAlertTriggered;
use App\Models\DirectMessage;
use App\Models\TenantUser;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * فاز ۱۰ — هشدارهای high/critical برای تیم درمان:
 * ثبت پیام داخلی پنل (اینباکس اپراتور/پزشک) + آماده برای پیامک به کادر در نسخه بعد.
 * هشدار بیمار جداگانه توسط NotifyOnDailyUrineKpiMissed ارسال می‌شود.
 */
class NotifyOnClinicalAlert implements ShouldQueue
{
    public string $queue = 'alerts';

    public function handle(ClinicalAlertTriggered $event): void
    {
        $alert = $event->alert;
        if (! in_array($alert->severity, [AlertSeverity::High->value, AlertSeverity::Critical->value], true)) {
            return;
        }

        app()->instance('currentTenantId', $alert->tenant_id);

        DirectMessage::create([
            'tenant_id' => $alert->tenant_id,
            'contact_id' => $alert->contact_id,
            'channel' => 'inapp',
            'subject' => "[{$alert->severity}] {$alert->title}",
            'body' => $alert->message,
            'status' => 'sent',
            'sent_at' => now(),
            'meta' => ['clinical_alert_id' => $alert->id, 'audience' => 'staff'],
        ]);
        // نسخه بعد: پیامک/push به کاربران نقش doctor و operator این tenant
    }
}
