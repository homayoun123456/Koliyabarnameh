<?php

declare(strict_types=1);

namespace App\Filament\Resources\DailyCapacityLimitResource\Pages;

use App\Filament\Resources\DailyCapacityLimitResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDailyCapacityLimits extends ListRecords
{
    protected static string $resource = DailyCapacityLimitResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
