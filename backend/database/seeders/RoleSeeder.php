<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * فاز ۳ — نقش‌های ثابت سیستم + مجوزهای پایه پنل.
 * super_admin با Gate::before همه‌چیز را می‌بیند؛ بقیه نقش‌ها مجوز صریح دارند.
 */
class RoleSeeder extends Seeder
{
    /** @var array<string, string[]> نقش → مجوزها */
    private const MATRIX = [
        'owner' => [
            'manage_tenant_settings', 'manage_users', 'manage_contacts', 'manage_scheduling',
            'manage_care_plans', 'view_kpi', 'manage_alerts', 'manage_broadcasts',
            'manage_rewards', 'manage_affiliates', 'view_reports', 'manage_surveys',
        ],
        'admin' => [
            'manage_users', 'manage_contacts', 'manage_scheduling', 'manage_care_plans',
            'view_kpi', 'manage_alerts', 'manage_broadcasts', 'manage_rewards',
            'manage_affiliates', 'view_reports', 'manage_surveys',
        ],
        'doctor' => [
            'manage_contacts', 'manage_scheduling', 'manage_care_plans', 'view_kpi',
            'manage_alerts', 'view_reports',
        ],
        'operator' => [
            'manage_contacts', 'manage_scheduling', 'view_kpi', 'manage_alerts', 'manage_surveys',
        ],
        'marketer' => [
            'manage_contacts', 'manage_broadcasts', 'manage_rewards', 'manage_affiliates', 'view_reports',
        ],
    ];

    public function run(): void
    {
        $allPermissions = collect(self::MATRIX)->flatten()->unique();
        foreach ($allPermissions as $permission) {
            Permission::findOrCreate($permission);
        }

        Role::findOrCreate('super_admin'); // بدون مجوز صریح — Gate::before

        foreach (self::MATRIX as $role => $permissions) {
            Role::findOrCreate($role)->syncPermissions($permissions);
        }
    }
}
