<?php

declare(strict_types=1);

namespace App\Filament\Resources\TimeOffResource\Pages;

use App\Filament\Resources\TimeOffResource;
use Filament\Resources\Pages\CreateRecord;

class CreateTimeOff extends CreateRecord
{
    protected static string $resource = TimeOffResource::class;
}
