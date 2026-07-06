<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use Illuminate\Support\Facades\Gate;

/**
 * فاز ۳ — محدودسازی دسترسی Resourceهای پنل به مجوز Spatie.
 * هر Resource مقدار static $panelPermission را ست می‌کند؛
 * super_admin با Gate::before همیشه عبور می‌کند.
 */
trait HasPanelPermission
{
    public static function canViewAny(): bool
    {
        return Gate::allows(static::$panelPermission);
    }

    public static function canCreate(): bool
    {
        return Gate::allows(static::$panelPermission);
    }

    public static function canEdit($record): bool
    {
        return Gate::allows(static::$panelPermission);
    }

    public static function canDelete($record): bool
    {
        return Gate::allows(static::$panelPermission);
    }
}
