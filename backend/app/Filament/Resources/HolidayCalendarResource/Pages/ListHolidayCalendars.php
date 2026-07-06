<?php

declare(strict_types=1);

namespace App\Filament\Resources\HolidayCalendarResource\Pages;

use App\Filament\Resources\HolidayCalendarResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListHolidayCalendars extends ListRecords
{
    protected static string $resource = HolidayCalendarResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
