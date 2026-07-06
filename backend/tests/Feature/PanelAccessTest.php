<?php

declare(strict_types=1);

use App\Filament\Resources\ContactResource;
use App\Filament\Resources\RewardRuleResource;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use Database\Seeders\RoleSeeder;

// فاز ۳ — کنترل دسترسی پنل بر اساس نقش‌های Spatie

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->tenant = Tenant::create(['name' => 'Clinic', 'slug' => 'clinic']);
});

function makeStaff(string $role, Tenant $tenant): User
{
    $user = User::create([
        'name' => ucfirst($role),
        'email' => $role . '@clinic.test',
        'password' => 'secret-password',
    ]);
    $user->assignRole($role);
    TenantUser::create(['tenant_id' => $tenant->id, 'user_id' => $user->id, 'role' => $role]);

    return $user;
}

it('lets super_admin access the panel and every resource', function () {
    $user = User::create([
        'name' => 'Root', 'email' => 'root@carepath.test',
        'password' => 'secret-password', 'is_super_admin' => true,
    ]);

    expect($user->canAccessPanel(filament()->getPanel('admin')))->toBeTrue();

    $this->actingAs($user);
    expect(RewardRuleResource::canViewAny())->toBeTrue()
        ->and(ContactResource::canViewAny())->toBeTrue();
});

it('denies panel access to a user with no tenant membership', function () {
    $user = User::create([
        'name' => 'Nobody', 'email' => 'nobody@test.test', 'password' => 'secret-password',
    ]);

    expect($user->canAccessPanel(filament()->getPanel('admin')))->toBeFalse();
});

it('lets operator manage contacts but not reward rules', function () {
    $operator = makeStaff('operator', $this->tenant);

    expect($operator->canAccessPanel(filament()->getPanel('admin')))->toBeTrue();

    $this->actingAs($operator);
    expect(ContactResource::canViewAny())->toBeTrue()
        ->and(RewardRuleResource::canViewAny())->toBeFalse();
});

it('lets marketer manage reward rules', function () {
    $marketer = makeStaff('marketer', $this->tenant);

    $this->actingAs($marketer);
    expect(RewardRuleResource::canViewAny())->toBeTrue();
});

it('renders the login page', function () {
    $this->get('/admin/login')->assertOk();
});
