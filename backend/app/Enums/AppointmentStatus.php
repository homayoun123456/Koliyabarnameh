<?php

declare(strict_types=1);

namespace App\Enums;

enum AppointmentStatus: string
{
    case Held = 'held';
    case Booked = 'booked';
    case Confirmed = 'confirmed';
    case Arrived = 'arrived';
    case Completed = 'completed';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';

    /** وضعیت‌هایی که اسلات را اشغال می‌کنند */
    public static function blocking(): array
    {
        return [self::Held->value, self::Booked->value, self::Confirmed->value, self::Arrived->value];
    }
}
