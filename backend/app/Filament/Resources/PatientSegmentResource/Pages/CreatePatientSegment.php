<?php

declare(strict_types=1);

namespace App\Filament\Resources\PatientSegmentResource\Pages;

use App\Filament\Resources\PatientSegmentResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePatientSegment extends CreateRecord
{
    protected static string $resource = PatientSegmentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['criteria_json'] = PatientSegmentResource::cleanCriteria($data['criteria_json'] ?? []);

        return $data;
    }
}
