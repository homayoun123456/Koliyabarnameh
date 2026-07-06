<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\App;

use App\Models\CarePlan;
use App\Models\StonePassageReport;
use App\Models\StoneReportImage;
use App\Services\EventIngestor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * فاز ۱۲ — آپلود عکس سنگ دفع‌شده (multipart، آفلاین‌محور با client_uuid).
 * POST /api/v1/app/stone-photos  {image, description?, client_uuid, reported_at?}
 */
class StonePhotoController extends Controller
{
    public function store(Request $request, EventIngestor $ingestor): JsonResponse
    {
        $data = $request->validate([
            'image' => ['required', 'image', 'max:8192'],
            'description' => ['nullable', 'string', 'max:1000'],
            'client_uuid' => ['required', 'uuid'],
            'reported_at' => ['nullable', 'date'],
        ]);

        $contact = $request->user();
        $tenantId = (int) $contact->tenant_id;

        $plan = CarePlan::where('contact_id', $contact->id)
            ->where('status', 'active')
            ->first();

        if ($plan === null) {
            return response()->json(['error' => 'no_active_care_plan'], 422);
        }

        // idempotency: ارسال دوباره همان عکس بعد از قطعی شبکه
        $existing = StonePassageReport::where('client_uuid', $data['client_uuid'])->first();
        if ($existing !== null) {
            return response()->json(['status' => 'duplicate', 'report_id' => $existing->id]);
        }

        $report = StonePassageReport::create([
            'tenant_id' => $tenantId,
            'care_plan_id' => $plan->id,
            'reported_at' => isset($data['reported_at']) ? now()->parse($data['reported_at']) : now(),
            'description' => $data['description'] ?? null,
            'client_uuid' => $data['client_uuid'],
        ]);

        $path = $request->file('image')->store("stone-photos/{$tenantId}/{$plan->id}");

        StoneReportImage::create([
            'stone_passage_report_id' => $report->id,
            'disk' => config('filesystems.default'),
            'path' => $path,
        ]);

        $ingestor->ingest($tenantId, [
            'name' => 'stone_photo_uploaded',
            'source' => 'app',
            'idempotency_key' => 'stone_photo_' . $data['client_uuid'],
            'payload' => ['report_id' => $report->id, 'care_plan_id' => $plan->id],
            'contact' => ['provider' => 'internal', 'external_id' => 'contact_' . $contact->id],
        ]);

        return response()->json(['status' => 'created', 'report_id' => $report->id], 201);
    }
}
