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

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('export_pdf')
                ->label(__('دانلود گزارش ۹۰ روزه (PDF)'))
                ->icon('heroicon-o-arrow-down-tray')
                ->visible(fn () => $this->latestPlan() !== null)
                ->action(function () {
                    $plan = $this->latestPlan();
                    $report = app(\App\Services\Reports\NinetyDayReportBuilder::class)->build($plan);

                    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reports.ninety-day', ['report' => $report]);

                    return response()->streamDownload(
                        fn () => print($pdf->output()),
                        "ninety-day-report-contact-{$this->record->id}.pdf",
                    );
                }),
        ];
    }

    private function latestPlan(): ?\App\Models\CarePlan
    {
        return \App\Models\CarePlan::where('contact_id', $this->record->id)
            ->orderByDesc('starts_on')
            ->first();
    }
}
