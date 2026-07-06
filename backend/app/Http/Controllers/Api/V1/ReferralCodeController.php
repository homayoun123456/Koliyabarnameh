<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Models\Contact;
use App\Models\ReferralCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * GET /api/v1/contacts/{contact}/referral-code
 * اپ برای نمایش «دعوت از دوستان» کد و لینک کاربر را می‌گیرد (اگر نبود، ساخته می‌شود).
 */
class ReferralCodeController extends Controller
{
    public function show(Contact $contact): JsonResponse
    {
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
}
