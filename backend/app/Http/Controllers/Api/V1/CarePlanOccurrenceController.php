<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\CarePlan;
use App\Models\CareTaskOccurrence;
use App\Services\OccurrenceGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * فاز ۸ — GET /api/v1/care-plans/current/occurrences?contact_id=&date=YYYY-MM-DD
 * اپ Flutter این endpoint را برای pull روزانه صدا می‌زند،
 * در SQLite محلی ذخیره و نوتیفیکیشن‌ها را «محلی» زمان‌بندی می‌کند.
 */
class CarePlanOccurrenceController extends Controller
{
    public function index(Request $request, OccurrenceGenerator $generator): JsonResponse
    {
        // مسیرهای اپ (auth:sanctum) contact را از توکن می‌گیرند؛ مسیرهای API key از پارامتر
        $authContact = $request->user() instanceof \App\Models\Contact ? $request->user() : null;

        $data = $request->validate([
            'contact_id' => [$authContact ? 'nullable' : 'required', 'exists:contacts,id'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $contactId = $authContact?->id ?? (int) $data['contact_id'];

        $plan = CarePlan::with(['tenant', 'wakeWindow'])
            ->where('contact_id', $contactId)
            ->where('status', 'active')
            ->first();

        if ($plan === null) {
            return response()->json(['care_plan' => null, 'occurrences' => []]);
        }

        $tz = $plan->tenant->timezone ?? 'UTC';
        $localDate = isset($data['date'])
            ? CarbonImmutable::parse($data['date'], $tz)
            : CarbonImmutable::now($tz);

        // اگر occurrenceهای آن روز هنوز تولید نشده‌اند (اپ جلوتر از cron شبانه است) همین‌جا بساز
        $generator->generateForDate($plan, $localDate);

        $dayStartUtc = $localDate->startOfDay()->utc();
        $dayEndUtc = $localDate->endOfDay()->utc();

        $occurrences = CareTaskOccurrence::with('task')
            ->whereHas('task', fn ($q) => $q->where('care_plan_id', $plan->id))
            ->whereBetween('due_at', [$dayStartUtc, $dayEndUtc])
            ->orderBy('due_at')
            ->get()
            ->map(fn (CareTaskOccurrence $o) => [
                'id' => $o->id,
                'task_type' => $o->task->type,
                'title' => $o->task->title,
                'instructions' => $o->task->instructions,
                'due_at' => $o->due_at->toIso8601String(),
                'status' => $o->status,
            ]);

        return response()->json([
            'care_plan' => [
                'id' => $plan->id,
                'starts_on' => $plan->starts_on->toDateString(),
                'ends_on' => $plan->ends_on->toDateString(),
                'urine_target_ml' => $plan->urine_target_ml,
                'timezone' => $tz,
            ],
            'occurrences' => $occurrences,
        ]);
    }
}
