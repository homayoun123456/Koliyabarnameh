<?php

declare(strict_types=1);

namespace App\Filament\Resources\DailyCapacityLimitResource\Pages;

use App\Filament\Resources\DailyCapacityLimitResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDailyCapacityLimit extends CreateRecord
{
    protected static string $resource = DailyCapacityLimitResource::class;
}
