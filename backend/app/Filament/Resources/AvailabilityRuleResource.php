<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\AvailabilityRuleResource\Pages;
use App\Models\AvailabilityRule;
use App\Models\Doctor;
use App\Models\VisitType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;

/** قالب هفتگی ساعات ویزیت هر پزشک — منبع SlotGenerator */
class AvailabilityRuleResource extends SchedulingResource
{
    protected static ?string $model = AvailabilityRule::class;
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    public static function getModelLabel(): string
    {
        return __('قالب هفتگی حضور');
    }
    public static function getPluralModelLabel(): string
    {
        return __('قالب هفتگی حضور');
    }
    protected static ?int $navigationSort = 3;

    /** weekday مطابق ISO کد موجود: 0=یکشنبه ... 6=شنبه */
    public const WEEKDAYS = [
        6 => 'شنبه', 0 => 'یکشنبه', 1 => 'دوشنبه', 2 => 'سه‌شنبه',
        3 => 'چهارشنبه', 4 => 'پنجشنبه', 5 => 'جمعه',
    ];

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('doctor_id')
                ->label(__('پزشک'))
                ->options(fn () => Doctor::pluck('name', 'id'))
                ->required(),
            Forms\Components\Select::make('weekday')
                ->label(__('روز هفته'))
                ->options(self::WEEKDAYS)
                ->required(),
            Forms\Components\TimePicker::make('start_time')->label(__('از ساعت'))->seconds(false)->required(),
            Forms\Components\TimePicker::make('end_time')->label(__('تا ساعت'))->seconds(false)->required()
                ->after('start_time'),
            Forms\Components\Select::make('visit_type_id')
                ->label(__('محدود به نوع ویزیت (اختیاری)'))
                ->options(fn () => VisitType::pluck('name', 'id'))
                ->nullable(),
            Forms\Components\TextInput::make('max_visits')
                ->label(__('سقف ویزیت در این بازه (خالی = بدون سقف)'))
                ->numeric()->minValue(1)->nullable(),
            Forms\Components\DatePicker::make('valid_from')->label(__('معتبر از تاریخ (اختیاری)')),
            Forms\Components\DatePicker::make('valid_to')->label(__('معتبر تا تاریخ (اختیاری)')),
            Forms\Components\Toggle::make('is_active')->label(__('فعال'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('doctor.name')->label(__('پزشک')),
                Tables\Columns\TextColumn::make('weekday')->label(__('روز'))
                    ->formatStateUsing(fn ($state) => self::WEEKDAYS[(int) $state] ?? $state),
                Tables\Columns\TextColumn::make('start_time')->label(__('از')),
                Tables\Columns\TextColumn::make('end_time')->label(__('تا')),
                Tables\Columns\TextColumn::make('max_visits')->label(__('سقف بازه'))->placeholder('—'),
                Tables\Columns\ToggleColumn::make('is_active')->label(__('فعال')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('doctor_id')->label(__('پزشک'))
                    ->options(fn () => Doctor::pluck('name', 'id')),
            ])
            ->defaultSort('weekday');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAvailabilityRules::route('/'),
            'create' => Pages\CreateAvailabilityRule::route('/create'),
            'edit' => Pages\EditAvailabilityRule::route('/{record}/edit'),
        ];
    }
}
