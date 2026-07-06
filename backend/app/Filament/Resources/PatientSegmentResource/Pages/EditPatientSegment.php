<?php

declare(strict_types=1);

namespace App\Filament\Resources\PatientSegmentResource\Pages;

use App\Filament\Resources\PatientSegmentResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPatientSegment extends EditRecord
{
    protected static string $resource = PatientSegmentResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['criteria_json'] = PatientSegmentResource::cleanCriteria($data['criteria_json'] ?? []);

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
