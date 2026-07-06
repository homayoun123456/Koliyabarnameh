<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * قانون پاداش قابل تنظیم توسط ادمین:
 * points + gift_subscription_days (30..365) + cash_amount + is_active
 */
class RewardRule extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = ['is_active' => 'bool'];

    protected static function booted(): void
    {
        static::saving(function (self $rule): void {
            $min = (int) config('rewards.gift_days_min', 30);
            $max = (int) config('rewards.gift_days_max', 365);
            $rule->gift_subscription_days = max($min, min($max, (int) $rule->gift_subscription_days));
        });
    }
}
