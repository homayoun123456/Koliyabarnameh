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

    // فاز ۹ — ثبت ادرار (تکی/batch برای sync آفلاین اپ)
    Route::post('/urine-logs', [\App\Http\Controllers\Api\V1\UrineLogController::class, 'store']);

    // ماژول M — کد دعوت کاربر برای اپ
    Route::get('/contacts/{contact}/referral-code', [\App\Http\Controllers\Api\V1\ReferralCodeController::class, 'show']);
});

// لندینگ عمومی لینک دعوت (بدون احراز)
Route::get('/r/{slug}', [\App\Http\Controllers\Public\ReferralController::class, 'land']);

// صفحه عمومی نظرسنجی (بدون احراز — token یکتا)
Route::get('/s/{token}', [\App\Http\Controllers\Public\SurveyController::class, 'show']);
Route::post('/s/{token}', [\App\Http\Controllers\Public\SurveyController::class, 'submit']);

// Webhookهای سایت‌ها
Route::middleware([ResolveTenantFromApiKey::class])->prefix('webhooks')->group(function () {
    Route::post('/woocommerce', [WooCommerceWebhookController::class, 'handle']);
    Route::post('/wordpress-form', [WordPressFormController::class, 'handle']);
});
