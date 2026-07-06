<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\SurveyRequest;
use App\Services\Messaging\MessageDispatcher;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Cron هر ۱۵ دقیقه: نظرسنجی‌های سررسیدشده را با لینک اختصاصی ارسال می‌کند. */
class SendDueSurveysJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(MessageDispatcher $dispatcher): void
    {
        SurveyRequest::withoutGlobalScopes()
            ->where('status', 'scheduled')
            ->where('scheduled_for', '<=', now())
            ->with('contact')
            ->chunkById(200, function ($requests) use ($dispatcher): void {
                foreach ($requests as $request) {
                    app()->instance('currentTenantId', $request->tenant_id);

                    $dispatcher->sendTemplate($request->contact, 'survey_invitation', 'sms', [
                        'survey_link' => url("/s/{$request->token}"),
                    ]);

                    $request->update(['status' => 'sent', 'sent_at' => now()]);
                }
            });
    }
}
