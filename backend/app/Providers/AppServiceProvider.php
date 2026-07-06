<?php

declare(strict_types=1);

namespace App\Providers;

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

    public function boot(): void {}
}
