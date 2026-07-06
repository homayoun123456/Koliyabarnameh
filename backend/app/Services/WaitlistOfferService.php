<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentWaitlist;
use App\Services\Messaging\MessageDispatcher;
use Illuminate\Support\Facades\DB;

/**
 * فاز ۷ — پیشنهاد اسلات آزادشده به لیست انتظار.
 * وقتی رزروی cancel می‌شود: اولین نفر منطبق (همان پزشک، تاریخ اسلات داخل بازه ترجیحی،
 * قدیمی‌ترین ثبت) پیام «اسلات آزاد شد» می‌گیرد و وضعیتش offered می‌شود.
 */
class WaitlistOfferService
{
    public function __construct(private MessageDispatcher $dispatcher) {}

    public function offerFreedSlot(Appointment $cancelled): ?AppointmentWaitlist
    {
        $slotDate = $cancelled->starts_at->toDateString();

        return DB::transaction(function () use ($cancelled, $slotDate): ?AppointmentWaitlist {
            // قفل ردیف تا دو کنسلی هم‌زمان یک نفر را دو بار offer نکنند
            $entry = AppointmentWaitlist::withoutGlobalScopes()
                ->where('tenant_id', $cancelled->tenant_id)
                ->where('doctor_id', $cancelled->doctor_id)
                ->where('status', 'waiting')
                ->where(fn ($q) => $q->whereNull('preferred_from')->orWhere('preferred_from', '<=', $slotDate))
                ->where(fn ($q) => $q->whereNull('preferred_to')->orWhere('preferred_to', '>=', $slotDate))
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();

            if ($entry === null) {
                return null;
            }

            $entry->update(['status' => 'offered', 'notified_at' => now()]);

            $contact = $entry->contact()->withoutGlobalScopes()->first();
            $tz = $cancelled->tenant?->timezone ?? 'UTC';

            try {
                $this->dispatcher->sendTemplate($contact, 'waitlist_slot_freed', 'sms', [
                    'doctor' => $cancelled->doctor()->withoutGlobalScopes()->first()?->name ?? '',
                    'slot_time' => $cancelled->starts_at->setTimezone($tz)->format('Y-m-d H:i'),
                ]);
            } catch (\DomainException $e) {
                // نبود قالب نباید کنسلی را بشکند
                logger()->warning('waitlist offer message skipped: ' . $e->getMessage());
            }

            return $entry;
        });
    }
}
