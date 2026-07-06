<?php

declare(strict_types=1);

namespace App\Http\Controllers\Webhooks;

use App\Models\WebhookLog;
use App\Services\EventIngestor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Webhook ووکامرس: order.completed → subscription_purchase
 * تنظیم در ووکامرس: Webhook با topic «Order updated/completed»
 * به آدرس POST /webhooks/woocommerce با هدر X-Api-Key.
 */
class WooCommerceWebhookController extends Controller
{
    public function handle(Request $request, EventIngestor $ingestor): JsonResponse
    {
        $tenantId = (int) app('currentTenantId');
        $body = $request->all();

        $log = WebhookLog::create([
            'tenant_id' => $tenantId,
            'source' => 'woocommerce',
            'endpoint' => $request->path(),
            'body' => $body,
            'status' => 'received',
        ]);

        try {
            if (($body['status'] ?? null) !== 'completed') {
                $log->update(['status' => 'processed']);
                return response()->json(['status' => 'ignored']);
            }

            $billing = $body['billing'] ?? [];

            $event = $ingestor->ingest($tenantId, [
                'name' => 'subscription_purchase',
                'source' => 'woocommerce',
                'idempotency_key' => 'wc_order_' . ($body['id'] ?? uniqid()),
                'occurred_at' => $body['date_completed'] ?? now()->toIso8601String(),
                'payload' => [
                    'order_id' => $body['id'] ?? null,
                    'total' => $body['total'] ?? null,
                    'currency' => $body['currency'] ?? null,
                    'items' => collect($body['line_items'] ?? [])->pluck('name'),
                ],
                'contact' => [
                    'provider' => 'woocommerce',
                    'external_id' => (string) ($body['customer_id'] ?: 'guest_' . ($body['id'] ?? '')),
                    'phone' => $billing['phone'] ?? null,
                    'email' => $billing['email'] ?? null,
                    'first_name' => $billing['first_name'] ?? null,
                    'last_name' => $billing['last_name'] ?? null,
                    'city' => $billing['city'] ?? null,
                    'country_code' => $billing['country'] ?? null,
                    'type' => 'customer',
                    // اگر کد معرف در متادیتای سفارش بود (کوپن/فیلد سفارشی)
                    'referral_code' => collect($body['meta_data'] ?? [])
                        ->firstWhere('key', 'referral_code')['value'] ?? null,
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
