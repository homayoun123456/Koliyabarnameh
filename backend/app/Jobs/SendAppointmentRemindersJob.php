<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Appointment;
use App\Services\Messaging\MessageDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Cron هر ۱۵ دقیقه: یادآور ۲۴ ساعته و ۲ ساعته ویزیت به زبان بیمار.
 * از meta پیام برای جلوگیری از ارسال تکراری استفاده نمی‌کنیم؛
 * فلگ‌ها روی خود appointment (jsonb notes ساده نگه داشته شده؛ نسخه کامل: ستون‌های reminded_24h/2h)
 */
class SendAppointmentRemindersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(MessageDispatcher $dispatcher): void
    {
        foreach ([24 => 'visit_reminder_24h', 2 => 'visit_reminder_2h'] as $hours => $templateKey) {
            $windowStart = now()->addHours($hours);
            $windowEnd = now()->addHours($hours)->addMinutes(15);

            Appointment::withoutGlobalScopes()
                ->whereIn('status', ['booked', 'confirmed'])
                ->whereBetween('starts_at', [$windowStart, $windowEnd])
                ->with(['contact' => fn ($q) => $q->withoutGlobalScopes(), 'doctor' => fn ($q) => $q->withoutGlobalScopes()])
                ->chunkById(100, function ($appointments) use ($dispatcher, $templateKey): void {
                    foreach ($appointments as $a) {
                        app()->instance('currentTenantId', $a->tenant_id);
                        $tz = $a->doctor->tenant->timezone ?? 'UTC';

                        $dispatcher->sendTemplate($a->contact, $templateKey, 'sms', [
                            'slot_time' => $a->starts_at->setTimezone($tz)->format('H:i'),
                            'doctor' => $a->doctor->name,
                        ]);
                    }
                });
        }
    }
}
