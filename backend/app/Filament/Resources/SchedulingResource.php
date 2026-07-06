<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Concerns\HasPanelPermission;
use Filament\Resources\Resource;

/** پایه مشترک Resourceهای فاز ۷ — گروه ناوبری و مجوز یکسان */
abstract class SchedulingResource extends Resource
{
    use HasPanelPermission;

    protected static string $panelPermission = 'manage_scheduling';

    public static function getNavigationGroup(): ?string
    {
        return __('زمان‌بندی ویزیت');
    }
}
