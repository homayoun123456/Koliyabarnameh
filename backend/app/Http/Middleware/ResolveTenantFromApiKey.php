<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;

/**
 * احراز هویت ورودی‌های سایت‌ها (WooCommerce/WordPress/Custom) با API Key.
 * هدر: X-Api-Key: <plain key>  →  hash مقایسه می‌شود، tenant ست می‌شود.
 */
class ResolveTenantFromApiKey
{
    public function handle(Request $request, Closure $next)
    {
        $plain = $request->header('X-Api-Key');
        if (! $plain) {
            return response()->json(['error' => 'missing_api_key'], 401);
        }

        $apiKey = ApiKey::query()
            ->where('key_hash', hash('sha256', $plain))
            ->where('is_active', true)
            ->first();

        if (! $apiKey) {
            return response()->json(['error' => 'invalid_api_key'], 401);
        }

        $apiKey->forceFill(['last_used_at' => now()])->saveQuietly();

        app()->instance('currentTenantId', $apiKey->tenant_id);
        $request->attributes->set('api_key', $apiKey);

        return $next($request);
    }
}
