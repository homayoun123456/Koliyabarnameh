<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\HolidayCalendarResource\Pages;
use App\Models\HolidayCalendar;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;

/** تعطیلات رسمی per کشور — با «درج گروهی» قابل import است */
class HolidayCalendarResource extends SchedulingResource
{
    protected static ?string $model = HolidayCalendar::class;
    protected static ?string $navigationIcon = 'heroicon-o-calendar';
    public static function getModelLabel(): string
    {
        return __('تعطیلی رسمی');
    }
    public static function getPluralModelLabel(): string
    {
        return __('تقویم تعطیلات');
    }
    protected static ?int $navigationSort = 6;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('country_code')
                ->label(__('کد کشور (IR, TR, ...)'))
                ->length(2)->default('IR')->required(),
            Forms\Components\DatePicker::make('holiday_date')->label(__('تاریخ'))->required(),
            Forms\Components\TextInput::make('title')->label(__('عنوان'))->required(),
            Forms\Components\Select::make('calendar_type')
                ->label(__('نوع'))
                ->options(['official' => 'رسمی', 'custom' => 'اختصاصی مرکز'])
                ->default('official'),
            Forms\Components\Toggle::make('is_recurring')->label(__('هر سال تکرار می‌شود'))->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('holiday_date')->label(__('تاریخ'))->date()->sortable(),
                Tables\Columns\TextColumn::make('title')->label(__('عنوان'))->searchable(),
                Tables\Columns\TextColumn::make('country_code')->label(__('کشور'))->badge(),
                Tables\Columns\IconColumn::make('is_recurring')->label(__('سالانه'))->boolean(),
            ])
            ->defaultSort('holiday_date');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHolidayCalendars::route('/'),
            'create' => Pages\CreateHolidayCalendar::route('/create'),
            'edit' => Pages\EditHolidayCalendar::route('/{record}/edit'),
        ];
    }
}
