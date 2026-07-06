<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\App;

use App\Models\Contact;
use App\Models\ContactDevice;
use App\Services\Messaging\Contracts\SmsDriver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

/**
 * فاز ۱۲ — ورود اپ بیمار با موبایل/OTP (Sanctum).
 *
 * POST /api/v1/app/otp/request {phone}
 * POST /api/v1/app/otp/verify  {phone, code, device_uuid, platform?, push_token?}
 *      → {token, contact_id}
 *
 * tenant از X-Api-Key (اپ per-clinic کانفیگ می‌شود). کد ۵ دقیقه اعتبار دارد
 * و hash آن نگه‌داری می‌شود؛ در local/testing برای دمو در پاسخ برمی‌گردد.
 */
class AuthController extends Controller
{
    private const OTP_TTL_SECONDS = 300;
    private const MAX_ATTEMPTS = 5;

    public function requestOtp(Request $request, SmsDriver $sms): JsonResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:20']]);
        $tenantId = (int) app('currentTenantId');
        $phone = $this->normalizePhone($data['phone']);

        // ورود فقط برای مخاطب موجود؛ ثبت‌نام از مسیر رویداد signup/سایت انجام می‌شود
        $contact = Contact::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->where('phone', $phone)
            ->first();

        if ($contact === null) {
            return response()->json(['error' => 'contact_not_found'], 404);
        }

        $code = (string) random_int(100000, 999999);
        Cache::put($this->cacheKey($tenantId, $phone), [
            'hash' => Hash::make($code),
            'attempts' => 0,
            'contact_id' => $contact->id,
        ], self::OTP_TTL_SECONDS);

        try {
            $sms->send($phone, "کد ورود CarePath: {$code}");
        } catch (\Throwable $e) {
            logger()->warning('otp sms failed: ' . $e->getMessage());
        }

        return response()->json([
            'status' => 'sent',
            'expires_in' => self::OTP_TTL_SECONDS,
            // فقط برای dev/demo — در production هرگز برنمی‌گردد
            'debug_code' => app()->environment(['local', 'testing']) ? $code : null,
        ]);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:20'],
            'code' => ['required', 'digits:6'],
            'device_uuid' => ['required', 'string', 'max:64'],
            'platform' => ['nullable', 'in:android,ios'],
            'push_token' => ['nullable', 'string', 'max:512'],
        ]);

        $tenantId = (int) app('currentTenantId');
        $phone = $this->normalizePhone($data['phone']);
        $key = $this->cacheKey($tenantId, $phone);

        $otp = Cache::get($key);
        if ($otp === null) {
            return response()->json(['error' => 'otp_expired'], 422);
        }

        if ($otp['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget($key);

            return response()->json(['error' => 'too_many_attempts'], 429);
        }

        if (! Hash::check($data['code'], $otp['hash'])) {
            $otp['attempts']++;
            Cache::put($key, $otp, self::OTP_TTL_SECONDS);

            return response()->json(['error' => 'invalid_code'], 422);
        }

        Cache::forget($key);

        $contact = Contact::withoutGlobalScopes()->findOrFail($otp['contact_id']);

        // ثبت/به‌روزرسانی دستگاه برای push
        ContactDevice::updateOrCreate(
            ['tenant_id' => $tenantId, 'device_uuid' => $data['device_uuid']],
            [
                'contact_id' => $contact->id,
                'platform' => $data['platform'] ?? 'android',
                'push_token' => $data['push_token'] ?? null,
                'is_active' => true,
                'last_seen_at' => now(),
            ],
        );

        $token = $contact->createToken('app:' . $data['device_uuid'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'contact_id' => $contact->id,
            'locale' => $contact->effectiveLocale(),
        ]);
    }

    private function cacheKey(int $tenantId, string $phone): string
    {
        return "otp:{$tenantId}:{$phone}";
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^\d+]/', '', $phone);
        if (preg_match('/^09\d{9}$/', $digits)) {
            return '+98' . substr($digits, 1);
        }
        if (preg_match('/^9\d{9}$/', $digits)) {
            return '+98' . $digits;
        }

        return str_starts_with($digits, '+') ? $digits : '+' . $digits;
    }
}
