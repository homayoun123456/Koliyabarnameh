<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Appointment;
use App\Models\AvailabilityRule;
use App\Models\DailyCapacityLimit;
use App\Models\Doctor;
use App\Models\HolidayCalendar;
use App\Models\TimeOff;
use App\Models\VisitType;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * موتور تولید اسلات ویزیت به‌صورت real-time.
 *
 * Slots = قالب هفتگی پزشک
 *       − تعطیلات رسمی کشور tenant
 *       − مرخصی/بلاک‌های دستی (کل روز یا بازه‌ای)
 *       − رزروهای موجود (booked/confirmed/held غیرمنقضی)
 *       با اعمال «سقف تعداد ویزیت روزانه» و مدت/باـفر نوع ویزیت.
 *
 * هیچ اسلاتی از قبل در DB ساخته نمی‌شود؛ فقط رزرو قطعی/hold ذخیره می‌شود.
 */
class SlotGenerator
{
    /**
     * @return Collection<int, array{starts_at: CarbonImmutable, ends_at: CarbonImmutable}>
     */
    public function availableSlots(Doctor $doctor, VisitType $visitType, Carbon $localDate, string $tenantTz): Collection
    {
        $date = CarbonImmutable::parse($localDate->toDateString(), $tenantTz);

        // ۱) تعطیل رسمی؟
        if ($this->isHoliday($doctor, $date)) {
            return collect();
        }

        // ۲) قالب هفتگی این روز
        $rules = AvailabilityRule::where('doctor_id', $doctor->id)
            ->where('weekday', $date->dayOfWeek)
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('valid_from')->orWhere('valid_from', '<=', $date))
            ->where(fn ($q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $date))
            ->where(fn ($q) => $q->whereNull('visit_type_id')->orWhere('visit_type_id', $visitType->id))
            ->get();

        if ($rules->isEmpty()) {
            return collect();
        }

        // ۳) مرخصی/بلاک‌های این روز (شامل بلاک بخشی از روز)
        $dayStart = $date->startOfDay()->utc();
        $dayEnd = $date->endOfDay()->utc();
        $timeOffs = TimeOff::where('doctor_id', $doctor->id)
            ->where('starts_at', '<', $dayEnd)
            ->where('ends_at', '>', $dayStart)
            ->get();

        // ۴) رزروهای اشغال‌کننده
        $booked = Appointment::query()->blocking()
            ->where('doctor_id', $doctor->id)
            ->whereBetween('starts_at', [$dayStart, $dayEnd])
            ->get();

        // ۵) سقف ویزیت روزانه - مستقل از اسلات خالی
        $dailyCap = $this->dailyCap($doctor, $date);
        if ($dailyCap !== null && $booked->count() >= $dailyCap) {
            event(new \App\Events\DailyCapacityReached($doctor, $date->toDateString()));
            return collect();
        }

        $step = $visitType->duration_minutes + $visitType->buffer_minutes;
        $slots = collect();

        foreach ($rules as $rule) {
            $cursor = $date->setTimeFromTimeString((string) $rule->start_time);
            $windowEnd = $date->setTimeFromTimeString((string) $rule->end_time);
            $ruleCount = 0;

            while ($cursor->addMinutes($visitType->duration_minutes)->lte($windowEnd)) {
                $slotStart = $cursor->utc();
                $slotEnd = $cursor->addMinutes($visitType->duration_minutes)->utc();

                $free = ! $this->overlapsTimeOff($timeOffs, $slotStart, $slotEnd)
                    && ! $this->overlapsBooking($booked, $slotStart, $slotEnd)
                    && $slotStart->isFuture();

                if ($free) {
                    $slots->push(['starts_at' => $slotStart, 'ends_at' => $slotEnd]);
                    $ruleCount++;
                }

                if ($rule->max_visits !== null && $ruleCount >= $rule->max_visits) {
                    break;
                }

                $cursor = $cursor->addMinutes($step);
            }
        }

        // اعمال سقف روزانه روی خروجی
        if ($dailyCap !== null) {
            $remaining = max(0, $dailyCap - $booked->count());
            $slots = $slots->take($remaining);
        }

        return $slots->sortBy('starts_at')->values();
    }

    /** hold اتمیک ۱۰ دقیقه‌ای برای جلوگیری از رزرو هم‌زمان */
    public function holdSlot(Doctor $doctor, VisitType $vt, int $contactId, CarbonImmutable $startsAt, string $channel = 'app'): Appointment
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($doctor, $vt, $contactId, $startsAt, $channel) {
            $endsAt = $startsAt->addMinutes($vt->duration_minutes);

            $conflict = Appointment::query()->blocking()
                ->where('doctor_id', $doctor->id)
                ->where('starts_at', '<', $endsAt)
                ->where('ends_at', '>', $startsAt)
                ->lockForUpdate()
                ->exists();

            if ($conflict) {
                throw new \DomainException('slot_already_taken');
            }

            return Appointment::create([
                'tenant_id' => $doctor->tenant_id,
                'contact_id' => $contactId,
                'doctor_id' => $doctor->id,
                'visit_type_id' => $vt->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'held',
                'booked_channel' => $channel,
                'hold_expires_at' => now()->addMinutes((int) config('scheduling.slot_hold_minutes', 10)),
            ]);
        });
    }

    private function isHoliday(Doctor $doctor, CarbonImmutable $date): bool
    {
        return HolidayCalendar::query()
            ->where('holiday_date', $date->toDateString())
            ->where(function ($q) use ($doctor) {
                $q->whereNull('tenant_id')->orWhere('tenant_id', $doctor->tenant_id);
            })
            ->exists();
    }

    private function dailyCap(Doctor $doctor, CarbonImmutable $date): ?int
    {
        return DailyCapacityLimit::where('doctor_id', $doctor->id)
            ->where('effective_from', '<=', $date)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $date))
            ->orderByDesc('effective_from')
            ->value('max_visits_per_day');
    }

    private function overlapsTimeOff(Collection $timeOffs, CarbonImmutable $s, CarbonImmutable $e): bool
    {
        return $timeOffs->contains(fn ($t) => $t->starts_at->lt($e) && $t->ends_at->gt($s));
    }

    private function overlapsBooking(Collection $booked, CarbonImmutable $s, CarbonImmutable $e): bool
    {
        return $booked->contains(fn ($a) => $a->starts_at->lt($e) && $a->ends_at->gt($s));
    }
}
