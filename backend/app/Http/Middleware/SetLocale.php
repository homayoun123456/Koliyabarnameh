<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * فاز ۱۳ — تعیین زبان درخواست:
 * ?lang= یا هدر Accept-Language یا locale کاربر لاگین‌شده → پیش‌فرض tenant → fa
 */
class SetLocale
{
    private const SUPPORTED = ['fa', 'tr', 'en', 'ar', 'tk'];
    private const RTL = ['fa', 'ar'];

    public function handle(Request $request, Closure $next)
    {
        $locale = $request->query('lang')
            ?? $request->user()?->locale
            ?? substr((string) $request->header('Accept-Language'), 0, 2);

        if (! in_array($locale, self::SUPPORTED, true)) {
            $locale = 'fa';
        }

        app()->setLocale($locale);
        view()->share('dir', in_array($locale, self::RTL, true) ? 'rtl' : 'ltr');

        return $next($request);
    }
}
