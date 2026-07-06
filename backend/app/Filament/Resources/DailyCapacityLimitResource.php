<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\DailyCapacityLimitResource\Pages;
use App\Models\DailyCapacityLimit;
use App\Models\Doctor;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;

/** سقف تعداد ویزیت روزانه هر پزشک — مستقل از اسلات‌های خالی */
class DailyCapacityLimitResource extends SchedulingResource
{
    protected static ?string $model = DailyCapacityLimit::class;
    protected static ?string $navigationIcon = 'heroicon-o-scale';
    public static function getModelLabel(): string
    {
        return __('سقف روزانه ویزیت');
    }
    public static function getPluralModelLabel(): string
    {
        return __('سقف روزانه ویزیت');
    }
    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('doctor_id')
                ->label(__('پزشک'))
                ->options(fn () => Doctor::pluck('name', 'id'))
                ->required(),
            Forms\Components\TextInput::make('max_visits_per_day')
                ->label(__('حداکثر ویزیت در روز'))
                ->numeric()->minValue(1)->maxValue(200)->required(),
            Forms\Components\DatePicker::make('effective_from')->label(__('اجرا از تاریخ'))->required(),
            Forms\Components\DatePicker::make('effective_to')->label(__('تا تاریخ (خالی = نامحدود)')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('doctor.name')->label(__('پزشک')),
            Tables\Columns\TextColumn::make('max_visits_per_day')->label(__('سقف روزانه')),
            Tables\Columns\TextColumn::make('effective_from')->label(__('از'))->date(),
            Tables\Columns\TextColumn::make('effective_to')->label(__('تا'))->date()->placeholder(__('نامحدود')),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDailyCapacityLimits::route('/'),
            'create' => Pages\CreateDailyCapacityLimit::route('/create'),
            'edit' => Pages\EditDailyCapacityLimit::route('/{record}/edit'),
        ];
    }
}
