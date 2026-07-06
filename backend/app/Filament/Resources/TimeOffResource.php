<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\TimeOffResource\Pages;
use App\Models\Doctor;
use App\Models\TimeOff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;

/** مرخصی/تعطیلی دستی/بلاک بازه‌ای پزشک — این بازه‌ها از اسلات‌ها کم می‌شوند */
class TimeOffResource extends SchedulingResource
{
    protected static ?string $model = TimeOff::class;
    protected static ?string $navigationIcon = 'heroicon-o-no-symbol';
    public static function getModelLabel(): string
    {
        return __('مرخصی/بلاک');
    }
    public static function getPluralModelLabel(): string
    {
        return __('مرخصی و بلاک بازه‌ای');
    }
    protected static ?int $navigationSort = 5;

    public const TYPES = [
        'vacation' => 'مرخصی',
        'holiday' => 'تعطیلی',
        'manual' => 'بلاک دستی',
        'blocked_range' => 'بلاک بازه‌ای',
    ];

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('doctor_id')
                ->label(__('پزشک'))
                ->options(fn () => Doctor::pluck('name', 'id'))
                ->required(),
            Forms\Components\Select::make('type')->label(__('نوع'))->options(self::TYPES)->default('vacation')->required(),
            Forms\Components\DateTimePicker::make('starts_at')->label(__('از'))->seconds(false)->required(),
            Forms\Components\DateTimePicker::make('ends_at')->label(__('تا'))->seconds(false)->required()
                ->after('starts_at'),
            Forms\Components\TextInput::make('reason')->label(__('دلیل (اختیاری)')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('doctor.name')->label(__('پزشک')),
                Tables\Columns\TextColumn::make('type')->label(__('نوع'))
                    ->formatStateUsing(fn ($state) => self::TYPES[$state] ?? $state)->badge(),
                Tables\Columns\TextColumn::make('starts_at')->label(__('از'))->dateTime('Y-m-d H:i'),
                Tables\Columns\TextColumn::make('ends_at')->label(__('تا'))->dateTime('Y-m-d H:i'),
                Tables\Columns\TextColumn::make('reason')->label(__('دلیل'))->limit(30),
            ])
            ->defaultSort('starts_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTimeOffs::route('/'),
            'create' => Pages\CreateTimeOff::route('/create'),
            'edit' => Pages\EditTimeOff::route('/{record}/edit'),
        ];
    }
}
