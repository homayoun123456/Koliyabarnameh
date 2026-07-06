<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\RewardRule;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * Seed قوانین پاداش پیش‌فرض برای هر tenant.
 * ادمین بعداً از پنل Filament همه مقادیر را تغییر می‌دهد.
 */
class RewardRuleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Tenant::all() as $tenant) {
            foreach (config('rewards.default_rules') as $event => $r) {
                RewardRule::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'qualifying_event' => $event, 'applies_to' => 'referrer'],
                    [
                        'points' => $r['points'],
                        'gift_subscription_days' => $r['gift_subscription_days'],
                        'cash_amount' => $r['cash_amount'],
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}
