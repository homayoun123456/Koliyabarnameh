<?php

declare(strict_types=1);

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * کاربر پنل (کادر درمان/ادمین). بیماران = Contact و از این جدول جدا هستند.
 * عضویت در هر tenant با نقش، در جدول tenant_users نگه‌داری می‌شود.
 */
class User extends Authenticatable implements FilamentUser
{
    use HasRoles, Notifiable;

    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_super_admin' => 'bool',
        ];
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, 'tenant_users')
            ->withPivot('role')
            ->withTimestamps();
    }

    /** نقش کاربر در tenant مشخص (owner|admin|doctor|operator|marketer) */
    public function roleInTenant(int $tenantId): ?string
    {
        return TenantUser::where('user_id', $this->id)
            ->where('tenant_id', $tenantId)
            ->value('role');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->is_super_admin) {
            return true;
        }

        // دسترسی پنل فقط برای اعضای حداقل یک tenant فعال
        return TenantUser::where('user_id', $this->id)->exists();
    }
}
