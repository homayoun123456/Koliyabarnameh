<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Models\WebhookLog;
use App\Services\EventIngestor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * فرم‌های وردپرس (Contact Form 7 / Gravity / WPForms با webhook add-on)
 * → lead_created یا consultation_requested
 */
class WordPressFormController extends Controller
{
    public function handle(Request $request, EventIngestor $ingestor): JsonResponse
    {
        $tenantId = (int) app('currentTenantId');
        $body = $request->all();

        $log = WebhookLog::create([
            'tenant_id' => $tenantId,
            'source' => 'wordpress_form',
            'endpoint' => $request->path(),
            'body' => $body,
            'status' => 'received',
        ]);

        try {
            $event = $ingestor->ingest($tenantId, [
                'name' => $body['event_name'] ?? 'lead_created',
                'source' => 'wordpress',
                'idempotency_key' => $body['submission_id'] ?? null,
                'payload' => ['form' => $body['form_title'] ?? null, 'fields' => $body],
                'contact' => [
                    'phone' => $body['phone'] ?? $body['mobile'] ?? null,
                    'email' => $body['email'] ?? null,
                    'first_name' => $body['first_name'] ?? $body['name'] ?? null,
                    'last_name' => $body['last_name'] ?? null,
                    'referral_code' => $body['ref'] ?? null,
                ],
            ]);

            $log->update(['status' => $event ? 'processed' : 'duplicate']);

            return response()->json(['status' => 'ok']);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'error' => $e->getMessage()]);
            report($e);

            return response()->json(['status' => 'error'], 500);
        }
    }
}
