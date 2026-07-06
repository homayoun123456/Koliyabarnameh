<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\CarePlan;
use App\Models\UrineLog;
use App\Services\EventIngestor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * فاز ۹ — API ثبت ادرار از اپ بیمار.
 *
 * POST /api/v1/urine-logs  (تکی یا آرایه‌ای برای sync آفلاین)
 * هر رکورد client_uuid دارد → idempotent: اپ بعد از قطعی اینترنت
 * می‌تواند همان batch را دوباره بفرستد بدون ثبت تکراری.
 */
class UrineLogController extends Controller
{
    public function store(Request $request, EventIngestor $ingestor): JsonResponse
    {
        $authContact = $request->user() instanceof \App\Models\Contact ? $request->user() : null;

        $data = $request->validate([
            'contact_id' => [$authContact ? 'nullable' : 'required', 'exists:contacts,id'],
            'logs' => ['required', 'array', 'min:1', 'max:100'],
            'logs.*.client_uuid' => ['required', 'uuid'],
            'logs.*.logged_at' => ['required', 'date'],
            'logs.*.volume_ml' => ['required', 'integer', 'between:10,2000'],
            'logs.*.urine_color' => ['nullable', 'string', 'max:30'],
            'logs.*.has_blood' => ['nullable', 'boolean'],
            'logs.*.has_burning' => ['nullable', 'boolean'],
            'logs.*.pain_level' => ['nullable', 'integer', 'between:0,10'],
            'logs.*.notes' => ['nullable', 'string', 'max:500'],
        ]);

        $tenantId = (int) app('currentTenantId');
        $contactId = $authContact?->id ?? (int) $data['contact_id'];

        $carePlan = CarePlan::where('contact_id', $contactId)
            ->where('status', 'active')
            ->first();

        $results = [];

        foreach ($data['logs'] as $log) {
            $record = UrineLog::firstOrCreate(
                ['tenant_id' => $tenantId, 'client_uuid' => $log['client_uuid']],
                [
                    'contact_id' => $contactId,
                    'care_plan_id' => $carePlan?->id,
                    'logged_at' => now()->parse($log['logged_at']),
                    'volume_ml' => $log['volume_ml'],
                    'urine_color' => $log['urine_color'] ?? null,
                    'has_blood' => $log['has_blood'] ?? false,
                    'has_burning' => $log['has_burning'] ?? false,
                    'pain_level' => $log['pain_level'] ?? null,
                    'notes' => $log['notes'] ?? null,
                    'source' => 'app',
                ],
            );

            $results[] = [
                'client_uuid' => $log['client_uuid'],
                'status' => $record->wasRecentlyCreated ? 'created' : 'duplicate',
                'id' => $record->id,
            ];

            if ($record->wasRecentlyCreated) {
                $ingestor->ingest($tenantId, [
                    'name' => 'urine_logged',
                    'source' => 'app',
                    'idempotency_key' => 'urine_' . $log['client_uuid'],
                    'payload' => ['urine_log_id' => $record->id, 'volume_ml' => $record->volume_ml],
                ]);
            }
        }

        return response()->json(['results' => $results], 201);
    }
}
