<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\QualifyingEvent;
use App\Models\AppSubscription;
use App\Models\Contact;
use App\Models\Event;
use App\Models\PointTransaction;
use App\Models\Referral;
use App\Models\Reward;
use App\Models\RewardRule;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

/**
 * موتور پاداش Referral.
 *
 * منطق (طبق نیاز تأییدشده):
 * 1. برای هر رویداد واجد شرایط (نصب/ثبت‌نام/خرید اشتراک/رزرو ویزیت/تکمیل ESWL)
 *    rule فعالِ tenant خوانده می‌شود (امتیاز + روز هدیه اشتراک + مبلغ نقدی - همه در پنل قابل تنظیم).
 * 2. امتیاز به معرف داده می‌شود (دفتر کل point_transactions + کش balance).
 * 3. روزهای اشتراک هدیه (۳۰ تا ۳۶۵) به اشتراک اپ معرف اضافه می‌شود.
 * 4. اگر cash_amount > 0 و پاداش نقدی فعال باشد
 *    (toggle سراسری tenant یا override فردی contact) → واریز به کیف پول.
 * 5. هر رویداد فقط یک بار per referral پاداش می‌دهد (ضدتکرار).
 * 6. ضدتقلب: self-referral رد می‌شود، پنجره attribution چک می‌شود.
 */
class RewardEngine
{
    public function handleQualifyingEvent(Event $event): void
    {
        $qualifying = QualifyingEvent::tryFrom($event->name);
        if ($qualifying === null || $event->contact_id === null) {
            return;
        }

        $referral = Referral::where('referred_contact_id', $event->contact_id)
            ->whereIn('status', ['pending', 'qualified', 'rewarded'])
            ->first();

        if ($referral === null) {
            return;
        }

        // ضدتقلب و پنجره attribution
        if (! $referral->isWithinAttributionWindow()) {
            return;
        }
        if ($referral->alreadyRewardedFor($qualifying->value)) {
            return; // این رویداد قبلاً پاداش داده شده
        }
        if ($referral->referrer_type === 'contact' && (int) $referral->referrer_id === (int) $event->contact_id) {
            $referral->update(['status' => 'rejected', 'meta' => ['reason' => 'self_referral']]);
            return;
        }

        $rules = RewardRule::where('qualifying_event', $qualifying->value)
            ->where('is_active', true)
            ->get();

        if ($rules->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($rules, $referral, $qualifying, $event): void {
            foreach ($rules as $rule) {
                $recipients = $this->resolveRecipients($rule, $referral, $event);
                foreach ($recipients as $recipient) {
                    $this->grant($rule, $recipient, $referral, $qualifying);
                }
            }

            $referral->update([
                'status' => 'rewarded',
                'rewarded_events' => array_values(array_unique([
                    ...($referral->rewarded_events ?? []),
                    $qualifying->value,
                ])),
            ]);
        });

        event(new \App\Events\RewardGranted($referral, $qualifying->value));
    }

    /** @return Contact[] */
    private function resolveRecipients(RewardRule $rule, Referral $referral, Event $event): array
    {
        $recipients = [];

        if (in_array($rule->applies_to, ['referrer', 'both'], true) && $referral->referrer_type === 'contact') {
            if ($referrer = Contact::find($referral->referrer_id)) {
                $recipients[] = $referrer;
            }
        }
        if (in_array($rule->applies_to, ['referred', 'both'], true)) {
            if ($referred = Contact::find($event->contact_id)) {
                $recipients[] = $referred;
            }
        }

        return $recipients;
    }

    private function grant(RewardRule $rule, Contact $recipient, Referral $referral, QualifyingEvent $q): void
    {
        // 1) امتیاز
        if ($rule->points > 0) {
            $this->grantPoints($recipient, $rule->points, 'referral_' . $q->value, $referral);
        }

        // 2) هدیه اشتراک (۳۰ تا ۳۶۵ روز - تنظیم ادمین)
        if ($rule->gift_subscription_days > 0) {
            $this->grantSubscriptionDays($recipient, $rule->gift_subscription_days, $referral);
        }

        // 3) پاداش نقدی → فقط اگر toggle فعال باشد (tenant یا override فردی)
        if ($rule->cash_amount > 0 && $recipient->cashRewardsEnabled()) {
            $this->grantCash($recipient, (int) $rule->cash_amount, $referral, $q);
        }

        Reward::create([
            'tenant_id' => $rule->tenant_id,
            'referral_id' => $referral->id,
            'reward_rule_id' => $rule->id,
            'recipient_contact_id' => $recipient->id,
            'qualifying_event' => $q->value,
            'reward_type' => 'subscription_days',
            'reward_value' => $rule->gift_subscription_days,
            'status' => 'granted',
            'granted_at' => now(),
        ]);
    }

    private function grantPoints(Contact $c, int $points, string $reason, Referral $ref): void
    {
        $c->points_balance += $points;
        $c->save();

        PointTransaction::create([
            'tenant_id' => $c->tenant_id,
            'contact_id' => $c->id,
            'points' => $points,
            'reason' => $reason,
            'reference_type' => Referral::class,
            'reference_id' => $ref->id,
            'balance_after' => $c->points_balance,
        ]);
    }

    /** تمدید هوشمند: اگر اشتراک فعال دارد از انتهای آن، وگرنه از امروز */
    private function grantSubscriptionDays(Contact $c, int $days, Referral $ref): void
    {
        $current = AppSubscription::where('contact_id', $c->id)
            ->where('ends_at', '>', now())
            ->orderByDesc('ends_at')
            ->first();

        $startsAt = $current?->ends_at ?? now();

        AppSubscription::create([
            'tenant_id' => $c->tenant_id,
            'contact_id' => $c->id,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addDays($days),
            'source' => 'referral_reward',
            'reference_type' => Referral::class,
            'reference_id' => $ref->id,
        ]);
    }

    private function grantCash(Contact $c, int $amount, Referral $ref, QualifyingEvent $q): void
    {
        $wallet = Wallet::firstOrCreate(
            ['tenant_id' => $c->tenant_id, 'contact_id' => $c->id],
            ['balance' => 0, 'currency' => 'IRR'],
        );

        $wallet->credit($amount, 'referral_reward_' . $q->value, Referral::class, $ref->id);
    }
}
