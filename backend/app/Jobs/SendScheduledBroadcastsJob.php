<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use App\Models\Translation;
use App\Services\Messaging\MessageDispatcher;
use App\Services\SegmentQueryBuilder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * فاز ۱۱ — Cron هر ۵ دقیقه: اجرای کمپین‌های زمان‌بندی‌شده.
 *
 * حالت زبان:
 *  - fixed: همان body برای همه
 *  - per_recipient: اگر ترجمه‌ای با group=broadcast و item=broadcast_{id}
 *    برای زبان گیرنده ثبت شده باشد، جایگزین body می‌شود (fallback: body اصلی)
 */
class SendScheduledBroadcastsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(SegmentQueryBuilder $segments, MessageDispatcher $dispatcher): void
    {
        Broadcast::withoutGlobalScopes()
            ->where('status', 'scheduled')
            ->where('scheduled_at', '<=', now())
            ->with('segment')
            ->each(function (Broadcast $broadcast) use ($segments, $dispatcher): void {
                app()->instance('currentTenantId', $broadcast->tenant_id);
                $broadcast->update(['status' => 'sending']);

                $criteria = $broadcast->segment?->criteria_json ?? [];
                $query = $segments->build($criteria);

                $translations = $broadcast->language_mode === 'per_recipient'
                    ? Translation::where('group_key', 'broadcast')
                        ->where('item_key', 'broadcast_' . $broadcast->id)
                        ->pluck('value', 'locale')
                    : collect();

                $query->chunkById(200, function ($contacts) use ($broadcast, $dispatcher, $translations): void {
                    foreach ($contacts as $contact) {
                        $recipient = BroadcastRecipient::firstOrCreate(
                            ['broadcast_id' => $broadcast->id, 'contact_id' => $contact->id],
                            ['delivery_status' => 'pending'],
                        );
                        if (! $recipient->wasRecentlyCreated) {
                            continue; // قبلاً برایش ارسال شده (idempotent در retry)
                        }

                        $body = $translations[$contact->effectiveLocale()] ?? $broadcast->body;

                        try {
                            $dispatcher->sendRaw($contact, $broadcast->channel, $body, $broadcast->title);
                            $recipient->update(['delivery_status' => 'queued']);
                        } catch (\Throwable $e) {
                            $recipient->update(['delivery_status' => 'failed', 'failed_reason' => $e->getMessage()]);
                        }
                    }
                });

                $broadcast->update(['status' => 'sent', 'sent_at' => now()]);
            });
    }
}
