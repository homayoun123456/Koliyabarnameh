<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Contact;
use Closure;
use Illuminate\Http\Request;

/**
 * فاز ۱۲ — مسیرهای اپ بیمار (auth:sanctum):
 * کاربر توکن = Contact؛ tenant جاری از خود contact ست می‌شود
 * تا BelongsToTenant همه کوئری‌ها را ایزوله کند.
 */
class SetTenantFromContactToken
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user instanceof Contact) {
            return response()->json(['error' => 'invalid_token_subject'], 403);
        }

        app()->instance('currentTenantId', (int) $user->tenant_id);

        return $next($request);
    }
}
