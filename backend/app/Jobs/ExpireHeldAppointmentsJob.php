<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Cron هر ۵ دقیقه: holdهای منقضی را آزاد می‌کند تا اسلات دوباره قابل رزرو شود. */
class ExpireHeldAppointmentsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        Appointment::withoutGlobalScopes()
            ->where('status', 'held')
            ->where('hold_expires_at', '<', now())
            ->update(['status' => 'cancelled', 'notes' => 'hold_expired']);
    }
}
