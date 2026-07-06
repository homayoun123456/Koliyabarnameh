<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\App;

use App\Models\AppSubscription;
use App\Models\CarePlan;
use App\Models\ContactDevice;
use App\Models\ReferralCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** فاز ۱۲ — پروفایل/اشتراک/کد دعوت/دستگاه برای اپ بیمار (auth:sanctum) */
class MeController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $contact = $request->user();

        $subscription = AppSubscription::where('contact_id', $contact->id)
            ->where('ends_at', '>', now())
            ->orderByDesc('ends_at')
            ->first();

        $plan = CarePlan::where('contact_id', $contact->id)
            ->where('status', 'active')
            ->first();

        return response()->json([
            'contact_id' => $contact->id,
            'first_name' => $contact->first_name,
            'last_name' => $contact->last_name,
            'locale' => $contact->effectiveLocale(),
            'points_balance' => $contact->points_balance,
            'subscription_ends_at' => $subscription?->ends_at?->toIso8601String(),
            'active_care_plan_id' => $plan?->id,
            'urine_target_ml' => $plan?->urine_target_ml,
        ]);
    }

    /** کد و لینک دعوت (اگر نبود ساخته می‌شود) — صفحه «دعوت از دوستان» */
    public function referralCode(Request $request): JsonResponse
    {
        $contact = $request->user();

        $code = ReferralCode::where('owner_type', 'contact')
            ->where('owner_id', $contact->id)
            ->first()
            ?? ReferralCode::generateFor('contact', $contact->id, $contact->tenant_id);

        return response()->json([
            'code' => $code->code,
            'invite_link' => url('/r/' . $code->link_slug),
            'points_balance' => $contact->points_balance,
        ]);
    }

    /** به‌روزرسانی توکن push دستگاه */
    public function updateDevice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_uuid' => ['required', 'string', 'max:64'],
            'platform' => ['nullable', 'in:android,ios'],
            'push_token' => ['nullable', 'string', 'max:512'],
        ]);

        ContactDevice::updateOrCreate(
            ['tenant_id' => $request->user()->tenant_id, 'device_uuid' => $data['device_uuid']],
            [
                'contact_id' => $request->user()->id,
                'platform' => $data['platform'] ?? 'android',
                'push_token' => $data['push_token'] ?? null,
                'is_active' => true,
                'last_seen_at' => now(),
            ],
        );

        return response()->json(['status' => 'ok']);
    }
}
