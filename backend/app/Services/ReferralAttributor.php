<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Contact;
use App\Models\Referral;
use App\Models\ReferralCode;

/**
 * ثبت attribution معرفی (first-touch پیش‌فرض):
 * هر بیمار فقط یک معرف دارد (unique در DB) — کدهای بعدی نادیده گرفته می‌شوند
 * مگر سیاست tenant «last_touch» باشد.
 */
class ReferralAttributor
{
    public function attribute(Contact $referred, string $code): ?Referral
    {
        $refCode = ReferralCode::where('code', strtoupper(trim($code)))
            ->where('is_active', true)
            ->first();

        if (! $refCode) {
            return null;
        }

        // ضدتقلب: خوددعوتی
        if ($refCode->owner_type === 'contact' && (int) $refCode->owner_id === (int) $referred->id) {
            return null;
        }

        $existing = Referral::where('referred_contact_id', $referred->id)->first();
        $policy = config('rewards.attribution_policy', 'first_touch');

        if ($existing && $policy === 'first_touch') {
            return $existing;
        }

        $windowDays = (int) config('rewards.attribution_window_days', 30);
        $attributes = [
            'tenant_id' => $referred->tenant_id,
            'referral_code_id' => $refCode->id,
            'referrer_type' => $refCode->owner_type,
            'referrer_id' => $refCode->owner_id,
            'status' => 'pending',
            'attribution_type' => $policy,
            'attributed_at' => now(),
            'attribution_expires_at' => now()->addDays($windowDays),
        ];

        return $existing
            ? tap($existing)->update($attributes)
            : Referral::create([...$attributes, 'referred_contact_id' => $referred->id]);
    }
}
