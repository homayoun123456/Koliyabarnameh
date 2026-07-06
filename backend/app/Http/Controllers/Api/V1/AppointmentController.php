<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\VisitType;
use App\Services\EventIngestor;
use App\Services\SlotGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * چرخه رزرو:
 * POST /appointments/hold     → قفل ۱۰ دقیقه‌ای اسلات
 * POST /appointments/{id}/confirm → قطعی‌شدن + event «visit_booked» (→ RewardEngine!)
 * POST /appointments/{id}/cancel  → کنسلی + پیشنهاد به waitlist
 */
class AppointmentController extends Controller
{
    public function hold(Request $request, SlotGenerator $slots): JsonResponse
    {
        $data = $request->validate([
            'doctor_id' => ['required', 'exists:doctors,id'],
            'visit_type_id' => ['required', 'exists:visit_types,id'],
            'contact_id' => ['required', 'exists:contacts,id'],
            'starts_at' => ['required', 'date'],
            'channel' => ['nullable', 'in:app,panel,phone,web'],
        ]);

        try {
            $appointment = $slots->holdSlot(
                Doctor::findOrFail($data['doctor_id']),
                VisitType::findOrFail($data['visit_type_id']),
                (int) $data['contact_id'],
                CarbonImmutable::parse($data['starts_at'])->utc(),
                $data['channel'] ?? 'app',
            );
        } catch (\DomainException) {
            return response()->json(['error' => 'slot_already_taken'], 409);
        }

        return response()->json([
            'appointment_id' => $appointment->id,
            'status' => 'held',
            'hold_expires_at' => $appointment->hold_expires_at->toIso8601String(),
        ], 201);
    }

    public function confirm(Appointment $appointment, EventIngestor $ingestor): JsonResponse
    {
        if ($appointment->status->value !== 'held' || $appointment->hold_expires_at->isPast()) {
            return response()->json(['error' => 'hold_expired_or_invalid'], 422);
        }

        $appointment->update(['status' => 'booked']);

        // این event موتور پاداش referral را هم فعال می‌کند (visit_booked → ۶ ماه هدیه به معرف)
        $ingestor->ingest($appointment->tenant_id, [
            'name' => 'visit_booked',
            'source' => 'scheduling',
            'idempotency_key' => 'appointment_booked_' . $appointment->id,
            'payload' => ['appointment_id' => $appointment->id, 'doctor_id' => $appointment->doctor_id],
            'contact' => ['provider' => 'internal', 'external_id' => 'contact_' . $appointment->contact_id],
        ]);

        return response()->json(['status' => 'booked']);
    }

    public function cancel(
        Appointment $appointment,
        EventIngestor $ingestor,
        \App\Services\WaitlistOfferService $waitlist,
    ): JsonResponse {
        $appointment->update(['status' => 'cancelled']);

        $ingestor->ingest($appointment->tenant_id, [
            'name' => 'appointment_cancelled',
            'source' => 'scheduling',
            'idempotency_key' => 'appointment_cancelled_' . $appointment->id,
            'payload' => ['appointment_id' => $appointment->id],
        ]);

        // فاز ۷ — پیشنهاد اسلات آزادشده به اولین نفر منطبق لیست انتظار
        $offered = $waitlist->offerFreedSlot($appointment);

        return response()->json([
            'status' => 'cancelled',
            'waitlist_offered_to' => $offered?->contact_id,
        ]);
    }
}
