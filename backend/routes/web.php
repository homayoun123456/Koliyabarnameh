<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

// لندینگ عمومی لینک دعوت (بدون احراز - نیاز به session برای کوکی attribution)
Route::get('/r/{slug}', [\App\Http\Controllers\Public\ReferralController::class, 'land'])
    ->middleware('throttle:referral');

// صفحه عمومی نظرسنجی (بدون احراز — token یکتا، فرم Blade با CSRF)
Route::get('/s/{token}', [\App\Http\Controllers\Public\SurveyController::class, 'show']);
Route::post('/s/{token}', [\App\Http\Controllers\Public\SurveyController::class, 'submit']);
