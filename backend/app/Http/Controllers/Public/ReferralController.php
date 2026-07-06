<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Models\ReferralClick;
use App\Models\ReferralCode;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * لندینگ لینک دعوت: GET /r/{slug}
 * کلیک لاگ می‌شود (ip hash شده — حریم خصوصی) و کاربر با کد معرف
 * به صفحه نصب/لندینگ tenant هدایت می‌شود. اپ هنگام ثبت‌نام کد را می‌فرستد.
 */
class ReferralController extends Controller
{
    public function land(Request $request, string $slug)
    {
        $code = ReferralCode::withoutGlobalScopes()
            ->where('link_slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        ReferralClick::create([
            'tenant_id' => $code->tenant_id,
            'referral_code_id' => $code->id,
            'clicked_at' => now(),
            'ip_hash' => hash('sha256', (string) $request->ip()),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
            'landing_page' => $request->fullUrl(),
        ]);

        $tenant = $code->tenant;
        $landingUrl = data_get($tenant->settings, 'invite_landing_url', config('app.url'));

        return redirect()->away($landingUrl . '?ref=' . $code->code);
    }
}
