<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contact extends Model
{
    use BelongsToTenant, HasApiTokens, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'tags' => 'array',
        'cash_rewards_enabled' => 'bool',
    ];

    /**
     * منطق toggle پاداش نقدی:
     * null → پیروی از تنظیم سراسری tenant
     * true/false → override اختصاصی این کاربر (تیک فردی در پنل)
     */
    public function cashRewardsEnabled(): bool
    {
        return $this->cash_rewards_enabled ?? (bool) $this->tenant?->cash_rewards_enabled;
    }

    /** زبان مؤثر برای پیام‌ها */
    public function effectiveLocale(): string
    {
        return $this->locale ?? $this->tenant?->default_locale ?? 'fa';
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function carePlans(): HasMany
    {
        return $this->hasMany(CarePlan::class);
    }

    public function urineLogs(): HasMany
    {
        return $this->hasMany(UrineLog::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
