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
    protected static ?string $modelLabel = 'تعطیلی رسمی';
    protected static ?string $pluralModelLabel = 'تقویم تعطیلات';
    protected static ?int $navigationSort = 6;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('country_code')
                ->label('کد کشور (IR, TR, ...)')
                ->length(2)->default('IR')->required(),
            Forms\Components\DatePicker::make('holiday_date')->label('تاریخ')->required(),
            Forms\Components\TextInput::make('title')->label('عنوان')->required(),
            Forms\Components\Select::make('calendar_type')
                ->label('نوع')
                ->options(['official' => 'رسمی', 'custom' => 'اختصاصی مرکز'])
                ->default('official'),
            Forms\Components\Toggle::make('is_recurring')->label('هر سال تکرار می‌شود')->default(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('holiday_date')->label('تاریخ')->date()->sortable(),
                Tables\Columns\TextColumn::make('title')->label('عنوان')->searchable(),
                Tables\Columns\TextColumn::make('country_code')->label('کشور')->badge(),
                Tables\Columns\IconColumn::make('is_recurring')->label('سالانه')->boolean(),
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
