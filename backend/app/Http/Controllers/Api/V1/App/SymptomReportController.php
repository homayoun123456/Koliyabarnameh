<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\App;

use App\Enums\AlertSeverity;
use App\Models\CarePlan;
use App\Models\ClinicalAlert;
use App\Services\EventIngestor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * فاز ۱۲ — ثبت علائم از اپ (درد/خون/سوزش/تب).
 * درد شدید (>= آستانه clinical) بلافاصله هشدار high برای تیم درمان می‌سازد.
 * متن هشدار فقط وضعیت است — بدون توصیه پزشکی.
 */
class SymptomReportController extends Controller
{
    public function store(Request $request, EventIngestor $ingestor): JsonResponse
    {
        $data = $request->validate([
            'client_uuid' => ['required', 'uuid'],
            'pain_level' => ['nullable', 'integer', 'between:0,10'],
            'has_blood' => ['nullable', 'boolean'],
            'has_burning' => ['nullable', 'boolean'],
            'has_fever' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reported_at' => ['nullable', 'date'],
        ]);

        $contact = $request->user();
        $tenantId = (int) $contact->tenant_id;

        $event = $ingestor->ingest($tenantId, [
            'name' => 'symptom_reported',
            'source' => 'app',
            'idempotency_key' => 'symptom_' . $data['client_uuid'],
            'occurred_at' => $data['reported_at'] ?? now()->toIso8601String(),
            'payload' => $data,
            'contact' => ['provider' => 'internal', 'external_id' => 'contact_' . $contact->id],
        ]);

        if ($event === null) {
            return response()->json(['status' => 'duplicate']);
        }

        $painThreshold = (int) config('clinical.escalation.high_risk_pain_level_threshold', 8);
        $painLevel = (int) ($data['pain_level'] ?? 0);

        if ($painLevel >= $painThreshold || ! empty($data['has_fever']) || ! empty($data['has_blood'])) {
            $plan = CarePlan::where('contact_id', $contact->id)->where('status', 'active')->first();

            $alert = ClinicalAlert::firstOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'contact_id' => $contact->id,
                    'alert_type' => 'warning_symptoms',
                    'status' => 'open',
                ],
                [
                    'care_plan_id' => $plan?->id,
                    'severity' => AlertSeverity::High->value,
                    'title' => 'علائم هشدار گزارش‌شده توسط بیمار',
                    'message' => sprintf(
                        'درد: %d/10 | خون در ادرار: %s | تب: %s',
                        $painLevel,
                        ! empty($data['has_blood']) ? 'بله' : 'خیر',
                        ! empty($data['has_fever']) ? 'بله' : 'خیر',
                    ),
                    'triggered_at' => now(),
                    'meta' => ['source' => 'symptom_report', 'client_uuid' => $data['client_uuid']],
                ],
            );

            if ($alert->wasRecentlyCreated) {
                event(new \App\Events\ClinicalAlertTriggered($alert));
            }
        }

        return response()->json(['status' => 'created'], 201);
    }
}
