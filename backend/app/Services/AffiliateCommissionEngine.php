<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\QualifyingEvent;
use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\Event;
use App\Models\Referral;

/**
 * فاز ۱۴.۵ — کمیسیون افیلیت‌های حرفه‌ای (پزشک معرف، اینفلوئنسر، کلینیک همکار).
 *
 * مدل‌ها:
 *  percent → درصدی از مبلغ payload (مثلاً خرید اشتراک)
 *  fixed   → مبلغ ثابت به‌ازای رویداد (مثلاً هر بیمار ویزیت‌شده)
 *  tiered  → پلکانی بر اساس تعداد referralهای موفق ماه جاری
 *
 * چرخه: pending → approved (تأیید دستی ادمین برای ضدتقلب) → paid
 */
class AffiliateCommissionEngine
{
    public function handleQualifyingEvent(Event $event): void
    {
        if ($event->contact_id === null || QualifyingEvent::tryFrom($event->name) === null) {
            return;
        }

        $referral = Referral::where('referred_contact_id', $event->contact_id)
            ->where('referrer_type', 'affiliate')
            ->first();

        if (! $referral || ! $referral->isWithinAttributionWindow()) {
            return;
        }

        $affiliate = Affiliate::find($referral->referrer_id);
        if (! $affiliate || $affiliate->status !== 'active') {
            return;
        }

        // ضدتکرار: برای هر (referral, event) فقط یک کمیسیون
        $exists = AffiliateCommission::where('referral_id', $referral->id)
            ->where('source_event', $event->name)
            ->exists();
        if ($exists) {
            return;
        }

        $amount = $this->calculate($affiliate, $event);
        if ($amount <= 0) {
            return;
        }

        AffiliateCommission::create([
            'tenant_id' => $event->tenant_id,
            'affiliate_id' => $affiliate->id,
            'referral_id' => $referral->id,
            'source_event' => $event->name,
            'amount' => $amount,
            'currency' => 'IRR',
            'status' => 'pending', // تأیید دستی در پنل
        ]);
    }

    private function calculate(Affiliate $affiliate, Event $event): int
    {
        $cfg = $affiliate->commission_config_json;

        return match ($affiliate->commission_model) {
            'percent' => (int) round(((float) data_get($event->payload, 'total', 0)) * ((float) ($cfg['percent'] ?? 0)) / 100),
            'fixed' => (int) ($cfg['fixed'] ?? 0),
            'tiered' => $this->tiered($affiliate, $cfg['tiers'] ?? []),
            default => 0,
        };
    }

    /** tiers نمونه: [{"min_referrals":0,"amount":300000},{"min_referrals":10,"amount":500000}] */
    private function tiered(Affiliate $affiliate, array $tiers): int
    {
        $monthCount = AffiliateCommission::where('affiliate_id', $affiliate->id)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        $amount = 0;
        foreach ($tiers as $tier) {
            if ($monthCount >= (int) ($tier['min_referrals'] ?? 0)) {
                $amount = (int) ($tier['amount'] ?? 0);
            }
        }

        return $amount;
    }
}
