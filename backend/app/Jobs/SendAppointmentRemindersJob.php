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
 * ضدتکرار: فلگ‌های reminded_24h / reminded_2h روی appointment؛
 * پنجره جست‌وجو عمداً از فاصله cron بزرگ‌تر است تا اجرای عقب‌افتاده هم جا نماند.
 */
class SendAppointmentRemindersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(MessageDispatcher $dispatcher): void
    {
        // پنجره‌ها جدا هستند: یادآور ۲۴h برای [۲h..۲۴h] آینده، یادآور ۲h برای [الان..۲h]
        foreach ([
            ['visit_reminder_24h', 'reminded_24h', now()->addHours(2), now()->addHours(24)],
            ['visit_reminder_2h', 'reminded_2h', now(), now()->addHours(2)],
        ] as [$templateKey, $flag, $from, $to]) {
            Appointment::withoutGlobalScopes()
                ->whereIn('status', ['booked', 'confirmed'])
                ->where($flag, false)
                ->whereBetween('starts_at', [$from, $to])
                ->with(['contact' => fn ($q) => $q->withoutGlobalScopes(), 'doctor' => fn ($q) => $q->withoutGlobalScopes()])
                ->chunkById(100, function ($appointments) use ($dispatcher, $templateKey, $flag): void {
                    foreach ($appointments as $a) {
                        app()->instance('currentTenantId', $a->tenant_id);
                        $tz = $a->doctor->tenant->timezone ?? 'UTC';

                        // اول فلگ ست می‌شود تا اجرای موازی پیام تکراری نفرستد
                        $updated = Appointment::withoutGlobalScopes()
                            ->whereKey($a->id)
                            ->where($flag, false)
                            ->update([$flag => true]);

                        if ($updated === 0) {
                            continue;
                        }

                        $dispatcher->sendTemplate($a->contact, $templateKey, 'sms', [
                            'slot_time' => $a->starts_at->setTimezone($tz)->format('H:i'),
                            'doctor' => $a->doctor->name,
                        ]);
                    }
                });
        }
    }
}
