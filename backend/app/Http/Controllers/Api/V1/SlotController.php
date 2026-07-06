<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\Doctor;
use App\Models\VisitType;
use App\Services\SlotGenerator;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * GET /api/v1/doctors/{doctor}/slots?visit_type_id=&date=YYYY-MM-DD
 * خروجی: اسلات‌های آزاد به‌وقت محلی tenant (برای نمایش در اپ/سایت رزرو)
 */
class SlotController extends Controller
{
    public function index(Request $request, Doctor $doctor, SlotGenerator $slots): JsonResponse
    {
        $data = $request->validate([
            'visit_type_id' => ['required', 'integer', 'exists:visit_types,id'],
            'date' => ['required', 'date_format:Y-m-d'],
        ]);

        $visitType = VisitType::findOrFail($data['visit_type_id']);
        $tz = $doctor->tenant->timezone ?? 'UTC';

        $available = $slots->availableSlots($doctor, $visitType, Carbon::parse($data['date']), $tz);

        return response()->json([
            'doctor_id' => $doctor->id,
            'date' => $data['date'],
            'timezone' => $tz,
            'slots' => $available->map(fn ($s) => [
                'starts_at_utc' => $s['starts_at']->toIso8601String(),
                'starts_at_local' => $s['starts_at']->setTimezone($tz)->format('H:i'),
                'ends_at_local' => $s['ends_at']->setTimezone($tz)->format('H:i'),
            ]),
        ]);
    }
}
