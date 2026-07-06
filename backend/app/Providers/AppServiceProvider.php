<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // tenant جاری - توسط middleware مقداردهی می‌شود
        $this->app->singleton('currentTenantId', fn () => null);

        $this->app->bind(
            \App\Services\AI\Contracts\AiDriver::class,
            fn () => match (config('ai.driver')) {
                'anthropic' => new \App\Services\AI\Drivers\AnthropicDriver(),
                default => new \App\Services\AI\Drivers\NullDriver(),
            },
        );

        $this->app->bind(
            \App\Services\Messaging\Contracts\SmsDriver::class,
            fn () => match (config('messaging.sms_driver')) {
                'kavenegar' => new \App\Services\Messaging\Drivers\KavenegarDriver(),
                default => new \App\Services\Messaging\Drivers\LogDriver(),
            },
        );
    }

    public function boot(): void
    {
        // فاز ۳ — super_admin از همه Gateها عبور می‌کند
        Gate::before(fn ($user) => ($user->is_super_admin ?? false) ? true : null);

        // فاز ۱۶ — rate limit ورودی‌های عمومی
        RateLimiter::for('api', function (Request $request) {
            $key = $request->attributes->get('api_key')?->id
                ?? $request->user()?->id
                ?? $request->ip();

            return Limit::perMinute(120)->by('api:' . $key);
        });

        RateLimiter::for('referral', fn (Request $request) => Limit::perMinute(30)->by('ref:' . $request->ip()));
    }
}
