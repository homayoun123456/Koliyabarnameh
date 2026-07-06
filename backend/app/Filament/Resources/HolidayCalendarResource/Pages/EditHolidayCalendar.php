<?php

declare(strict_types=1);

namespace App\Filament\Resources\HolidayCalendarResource\Pages;

use App\Filament\Resources\HolidayCalendarResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditHolidayCalendar extends EditRecord
{
    protected static string $resource = HolidayCalendarResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
