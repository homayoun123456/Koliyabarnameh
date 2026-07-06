<x-filament-panels::page>
    {{-- خلاصه امروز/دیروز --}}
    @php
        $latest = \App\Models\DailyKpiSnapshot::where('contact_id', $record->id)->orderByDesc('kpi_date')->first();
    @endphp

    @if ($latest)
        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
            <x-filament::section>
                <span class="text-sm text-gray-500">آخرین روز محاسبه‌شده</span>
                <p class="text-xl font-bold">{{ $latest->kpi_date->format('Y-m-d') }}</p>
            </x-filament::section>
            <x-filament::section>
                <span class="text-sm text-gray-500">حجم ادرار</span>
                <p class="text-xl font-bold" dir="ltr">{{ number_format($latest->urine_output_total_ml) }} ml</p>
            </x-filament::section>
            <x-filament::section>
                <span class="text-sm text-gray-500">پایبندی به برنامه</span>
                <p class="text-xl font-bold" dir="ltr">{{ $latest->adherence_percent !== null ? $latest->adherence_percent . '%' : '—' }}</p>
            </x-filament::section>
            <x-filament::section>
                <span class="text-sm text-gray-500">taskهای ازدست‌رفته</span>
                <p class="text-xl font-bold">{{ $latest->missed_tasks_count }}</p>
            </x-filament::section>
        </div>
    @else
        <x-filament::section>
            هنوز KPI‌ای برای این بیمار محاسبه نشده است (نیازمند برنامه مراقبت فعال و اجرای شبانه).
        </x-filament::section>
    @endif

    @livewire(\App\Filament\Resources\ContactResource\Widgets\PatientUrineKpiChart::class, ['contactId' => $record->id])
</x-filament-panels::page>
