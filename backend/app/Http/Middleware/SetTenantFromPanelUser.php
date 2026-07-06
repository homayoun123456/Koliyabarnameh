<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\TenantUser;
use Closure;
use Illuminate\Http\Request;

/**
 * فاز ۳ — ایزوله‌سازی tenant در پنل Filament:
 * tenant جاری از عضویت کاربر لاگین‌شده ست می‌شود تا BelongsToTenant
 * روی همه کوئری‌های پنل اعمال شود.
 * super_admin بدون عضویت → بدون فیلتر (دید سراسری).
 */
class SetTenantFromPanelUser
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && ! $user->is_super_admin) {
            $tenantId = TenantUser::where('user_id', $user->id)->value('tenant_id');

            if ($tenantId !== null) {
                app()->instance('currentTenantId', (int) $tenantId);
            }
        }

        return $next($request);
    }
}
