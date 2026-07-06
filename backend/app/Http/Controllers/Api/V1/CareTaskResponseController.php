<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\CarePlan;
use App\Models\CareTaskOccurrence;
use App\Models\CareTaskResponse;
use App\Services\OccurrenceGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * فاز ۸ — پاسخ بیمار به taskهای برنامه مراقبت.
 *
 * POST /api/v1/care-task-responses (batch با client_uuid → sync آفلاین idempotent)
 * جریان: پاسخ ثبت → occurrence مربوطه done → اگر task مادرِ وابسته بود،
 * occurrence وابسته on-demand ساخته می‌شود (مثال: ورزش ۲۰ دقیقه بعد از آب).
 */
class CareTaskResponseController extends Controller
{
    public function store(Request $request, OccurrenceGenerator $generator): JsonResponse
    {
        $authContact = $request->user() instanceof \App\Models\Contact ? $request->user() : null;

        $data = $request->validate([
            'contact_id' => [$authContact ? 'nullable' : 'required', 'exists:contacts,id'],
            'responses' => ['required', 'array', 'min:1', 'max:100'],
            'responses.*.client_uuid' => ['required', 'uuid'],
            'responses.*.occurrence_id' => ['required', 'integer'],
            'responses.*.responded_at' => ['required', 'date'],
            'responses.*.data' => ['nullable', 'array'],
        ]);

        $tenantId = (int) app('currentTenantId');
        $contactId = $authContact?->id ?? (int) $data['contact_id'];

        $plan = CarePlan::where('contact_id', $contactId)
            ->where('status', 'active')
            ->first();

        if ($plan === null) {
            return response()->json(['error' => 'no_active_care_plan'], 422);
        }

        $results = [];

        foreach ($data['responses'] as $item) {
            // occurrence باید متعلق به برنامه فعال همین بیمار باشد (ایزوله‌سازی)
            $occurrence = CareTaskOccurrence::where('id', $item['occurrence_id'])
                ->whereHas('task', fn ($q) => $q->where('care_plan_id', $plan->id))
                ->first();

            if ($occurrence === null) {
                $results[] = ['client_uuid' => $item['client_uuid'], 'status' => 'not_found'];
                continue;
            }

            $response = CareTaskResponse::firstOrCreate(
                ['tenant_id' => $tenantId, 'client_uuid' => $item['client_uuid']],
                [
                    'care_task_occurrence_id' => $occurrence->id,
                    'responded_at' => now()->parse($item['responded_at']),
                    'data' => $item['data'] ?? null,
                    'source' => 'app',
                    'synced_offline' => true,
                ],
            );

            if ($response->wasRecentlyCreated) {
                $occurrence->update(['status' => 'done']);

                // task وابسته (ورزش ۲۰ دقیقه بعد از آب) — on-demand
                $generator->spawnDependent(
                    (int) $occurrence->care_plan_task_id,
                    CarbonImmutable::parse($item['responded_at']),
                );
            }

            $results[] = [
                'client_uuid' => $item['client_uuid'],
                'status' => $response->wasRecentlyCreated ? 'created' : 'duplicate',
                'occurrence_status' => $occurrence->fresh()->status,
            ];
        }

        return response()->json(['results' => $results], 201);
    }
}
