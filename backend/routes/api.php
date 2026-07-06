<?php

use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Webhooks\WooCommerceWebhookController;
use App\Http\Controllers\Webhooks\WordPressFormController;
use App\Http\Middleware\ResolveTenantFromApiKey;
use Illuminate\Support\Facades\Route;

// ورودی رویداد استاندارد — سایت اختصاصی / اپ / سیستم‌های دیگر
Route::middleware([ResolveTenantFromApiKey::class])->prefix('v1')->group(function () {
    Route::post('/events', [EventController::class, 'store']);

    // فاز ۷ — زمان‌بندی ویزیت
    Route::get('/doctors/{doctor}/slots', [\App\Http\Controllers\Api\V1\SlotController::class, 'index']);
    Route::post('/appointments/hold', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'hold']);
    Route::post('/appointments/{appointment}/confirm', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'confirm']);
    Route::post('/appointments/{appointment}/cancel', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'cancel']);

    // فاز ۸ — برنامه مراقبت: pull occurrenceهای روز + پاسخ taskها (sync آفلاین)
    Route::get('/care-plans/current/occurrences', [\App\Http\Controllers\Api\V1\CarePlanOccurrenceController::class, 'index']);
    Route::post('/care-task-responses', [\App\Http\Controllers\Api\V1\CareTaskResponseController::class, 'store']);

    // فاز ۹ — ثبت ادرار (تکی/batch برای sync آفلاین اپ)
    Route::post('/urine-logs', [\App\Http\Controllers\Api\V1\UrineLogController::class, 'store']);

    // ماژول M — کد دعوت کاربر برای اپ
    Route::get('/contacts/{contact}/referral-code', [\App\Http\Controllers\Api\V1\ReferralCodeController::class, 'show']);
});

// فاز ۱۲ — احراز اپ بیمار: OTP با X-Api-Key (اپ per-clinic کانفیگ می‌شود)
Route::middleware([ResolveTenantFromApiKey::class, 'throttle:otp'])->prefix('v1/app/otp')->group(function () {
    Route::post('/request', [\App\Http\Controllers\Api\V1\App\AuthController::class, 'requestOtp']);
    Route::post('/verify', [\App\Http\Controllers\Api\V1\App\AuthController::class, 'verifyOtp']);
});

// فاز ۱۲ — مسیرهای اپ بیمار با توکن Sanctum (contact-based)
Route::middleware(['auth:sanctum', \App\Http\Middleware\SetTenantFromContactToken::class])
    ->prefix('v1/app')->group(function () {
        Route::get('/me', [\App\Http\Controllers\Api\V1\App\MeController::class, 'show']);
        Route::get('/referral-code', [\App\Http\Controllers\Api\V1\App\MeController::class, 'referralCode']);
        Route::post('/devices', [\App\Http\Controllers\Api\V1\App\MeController::class, 'updateDevice']);

        // همان کنترلرهای v1 — contact از توکن استخراج می‌شود
        Route::get('/occurrences', [\App\Http\Controllers\Api\V1\CarePlanOccurrenceController::class, 'index']);
        Route::post('/care-task-responses', [\App\Http\Controllers\Api\V1\CareTaskResponseController::class, 'store']);
        Route::post('/urine-logs', [\App\Http\Controllers\Api\V1\UrineLogController::class, 'store']);

        Route::post('/stone-photos', [\App\Http\Controllers\Api\V1\App\StonePhotoController::class, 'store']);
        Route::post('/symptom-reports', [\App\Http\Controllers\Api\V1\App\SymptomReportController::class, 'store']);
    });

// توجه: لندینگ دعوت /r/{slug} و نظرسنجی /s/{token} به routes/web.php منتقل شدند
// (فرم Blade به session/CSRF نیاز دارد و لینک عمومی نباید پیشوند /api بگیرد)

// Webhookهای سایت‌ها
Route::middleware([ResolveTenantFromApiKey::class])->prefix('webhooks')->group(function () {
    Route::post('/woocommerce', [WooCommerceWebhookController::class, 'handle']);
    Route::post('/wordpress-form', [WordPressFormController::class, 'handle']);
});
