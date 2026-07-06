<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\QualifyingEvent;
use App\Events\RewardGranted;
use App\Models\Contact;
use App\Models\Reward;
use App\Services\Messaging\MessageDispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/** اطلاع پاداش به معرف: «۶ ماه اشتراک هدیه و ۸۰ امتیاز گرفتی» — به زبان خودش. */
class NotifyOnRewardGranted implements ShouldQueue
{
    public string $queue = 'messaging';

    public function __construct(private MessageDispatcher $dispatcher) {}

    public function handle(RewardGranted $event): void
    {
        $referral = $event->referral;
        app()->instance('currentTenantId', $referral->tenant_id);

        if ($referral->referrer_type !== 'contact') {
            return; // اطلاع به افیلیت‌ها از پنل خودشان (فاز ۱۴.۵)
        }

        $referrer = Contact::withoutGlobalScopes()->find($referral->referrer_id);
        $reward = Reward::withoutGlobalScopes()
            ->where('referral_id', $referral->id)
            ->where('qualifying_event', $event->qualifyingEvent)
            ->latest()
            ->first();

        if (! $referrer || ! $reward) {
            return;
        }

        $rule = $reward->reward_rule_id ? \App\Models\RewardRule::withoutGlobalScopes()->find($reward->reward_rule_id) : null;

        try {
            $this->dispatcher->sendTemplate($referrer, 'reward_granted', 'sms', [
                'event_label' => QualifyingEvent::from($event->qualifyingEvent)->labelFa(),
                'gift_days' => $reward->reward_value,
                'points' => $rule?->points ?? 0,
            ]);
        } catch (\DomainException $e) {
            // نبود قالب پیام نباید اعطای پاداش (هسته) را بشکند — فقط لاگ
            logger()->warning('reward_granted notification skipped: ' . $e->getMessage(), [
                'referral_id' => $referral->id,
            ]);
        }
    }
}
