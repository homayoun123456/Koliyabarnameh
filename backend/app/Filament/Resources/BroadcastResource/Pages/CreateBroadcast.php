<?php

declare(strict_types=1);

namespace App\Filament\Resources\BroadcastResource\Pages;

use App\Filament\Resources\BroadcastResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBroadcast extends CreateRecord
{
    protected static string $resource = BroadcastResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // زمان‌بندی‌شده اگر زمان دارد، وگرنه پیش‌نویس
        $data['status'] = filled($data['scheduled_at'] ?? null) ? 'scheduled' : 'draft';
        $data['created_by'] = auth()->id();

        return $data;
    }
}
