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
                'openai' => new \App\Services\AI\Drivers\OpenAiDriver(),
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

        // فاز ۵ — درایور کانال‌های غیرپیامکی (email/whatsapp/push) به تفکیک کانال
        $this->app->bind('messaging.channel.email', fn () => match (config('messaging.email_driver')) {
            'mail' => new \App\Services\Messaging\Drivers\EmailDriver(),
            default => new \App\Services\Messaging\Drivers\LogChannelDriver('email'),
        });

        $this->app->bind('messaging.channel.whatsapp', fn () => match (config('messaging.whatsapp.driver')) {
            'meta' => new \App\Services\Messaging\Drivers\MetaWhatsappDriver(),
            default => new \App\Services\Messaging\Drivers\LogChannelDriver('whatsapp'),
        });

        $this->app->bind('messaging.channel.push', fn () => match (config('messaging.push.driver')) {
            'fcm' => new \App\Services\Messaging\Drivers\FcmPushDriver(),
            default => new \App\Services\Messaging\Drivers\LogChannelDriver('push'),
        });
    }

    public function boot(): void
    {
        // فاز ۱۶ — HTTPS اجباری در production (پشت reverse proxy)
        if ($this->app->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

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

        // فاز ۱۲ — ضد brute-force ورود OTP
        RateLimiter::for('otp', fn (Request $request) => Limit::perMinute(5)
            ->by('otp:' . $request->ip() . ':' . (string) $request->input('phone')));
    }
}
