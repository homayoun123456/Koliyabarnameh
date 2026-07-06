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
 * ۱) پیام داخلی پنل (اینباکس اپراتور/پزشک)
 * ۲) پیامک به کاربران نقش doctor و operator همین tenant که شماره دارند
 * هشدار بیمار جداگانه توسط NotifyOnDailyUrineKpiMissed ارسال می‌شود.
 * نکته ایمنی: متن هشدار فقط وضعیت/عدد است — بدون دوز دارو یا تشخیص.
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

        $this->smsToCareTeam($alert);
    }

    /** پیامک فوری به کادر درمان (نقش‌های doctor/operator عضو همین tenant) */
    private function smsToCareTeam(\App\Models\ClinicalAlert $alert): void
    {
        $staffPhones = TenantUser::query()
            ->where('tenant_id', $alert->tenant_id)
            ->whereIn('role', ['doctor', 'operator'])
            ->join('users', 'users.id', '=', 'tenant_users.user_id')
            ->whereNotNull('users.phone')
            ->pluck('users.phone')
            ->unique();

        if ($staffPhones->isEmpty()) {
            return;
        }

        $body = "[هشدار {$alert->severity}] {$alert->title} — بیمار #{$alert->contact_id}. جزئیات در پنل.";
        $sms = app(\App\Services\Messaging\Contracts\SmsDriver::class);

        foreach ($staffPhones as $phone) {
            try {
                $sms->send($phone, $body);
            } catch (\Throwable $e) {
                // خطای یک شماره نباید اطلاع بقیه کادر را متوقف کند
                logger()->warning('staff alert sms failed: ' . $e->getMessage(), [
                    'alert_id' => $alert->id,
                ]);
            }
        }
    }
}
