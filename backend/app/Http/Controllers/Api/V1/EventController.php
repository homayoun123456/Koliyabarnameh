<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Services\EventIngestor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * POST /api/v1/events — ورودی استاندارد رویداد از سایت اختصاصی/اپ/سیستم‌های دیگر.
 * احراز: هدر X-Api-Key (middleware ResolveTenantFromApiKey)
 */
class EventController extends Controller
{
    public function store(Request $request, EventIngestor $ingestor): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'occurred_at' => ['nullable', 'date'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
            'source' => ['nullable', 'string', 'max:40'],
            'payload' => ['nullable', 'array'],
            'contact' => ['nullable', 'array'],
            'contact.phone' => ['nullable', 'string', 'max:20'],
            'contact.email' => ['nullable', 'email'],
            'contact.first_name' => ['nullable', 'string', 'max:100'],
            'contact.last_name' => ['nullable', 'string', 'max:100'],
            'contact.locale' => ['nullable', 'in:fa,tr,en,ar,tk'],
            'contact.country_code' => ['nullable', 'string', 'size:2'],
            'contact.provider' => ['nullable', 'string', 'max:40'],
            'contact.external_id' => ['nullable', 'string', 'max:120'],
            'contact.referral_code' => ['nullable', 'string', 'max:20'],
        ]);

        $event = $ingestor->ingest((int) app('currentTenantId'), $data);

        return response()->json([
            'status' => $event ? 'accepted' : 'duplicate',
            'event_id' => $event?->id,
        ], $event ? 201 : 200);
    }
}
