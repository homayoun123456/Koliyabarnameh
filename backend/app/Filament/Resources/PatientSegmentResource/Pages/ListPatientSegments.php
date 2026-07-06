<?php

declare(strict_types=1);

namespace App\Filament\Resources\PatientSegmentResource\Pages;

use App\Filament\Resources\PatientSegmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPatientSegments extends ListRecords
{
    protected static string $resource = PatientSegmentResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
