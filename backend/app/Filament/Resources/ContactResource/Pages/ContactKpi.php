<?php

declare(strict_types=1);

namespace App\Filament\Resources\ContactResource\Pages;

use App\Filament\Resources\ContactResource;
use App\Models\Contact;
use Filament\Resources\Pages\Page;

/** فاز ۹ — داشبورد KPI یک بیمار (نمودار روزانه از daily_kpi_snapshots) */
class ContactKpi extends Page
{
    protected static string $resource = ContactResource::class;

    protected static string $view = 'filament.pages.contact-kpi';

    public Contact $record;

    public function getTitle(): string
    {
        return 'داشبورد KPI — ' . trim($this->record->first_name . ' ' . $this->record->last_name);
    }
}
