<?php

declare(strict_types=1);

namespace App\Enums;

/** رویدادهای واجد شرایط پاداش referral - به ترتیب سوددهی */
enum QualifyingEvent: string
{
    case AppInstall = 'app_install';
    case Signup = 'signup';
    case SubscriptionPurchase = 'subscription_purchase';
    case VisitBooked = 'visit_booked';
    case EswlCompleted = 'eswl_completed';

    public function labelFa(): string
    {
        return match ($this) {
            self::AppInstall => 'نصب اپ',
            self::Signup => 'ثبت‌نام',
            self::SubscriptionPurchase => 'خرید اشتراک',
            self::VisitBooked => 'رزرو ویزیت',
            self::EswlCompleted => 'تکمیل ESWL',
        };
    }
}
