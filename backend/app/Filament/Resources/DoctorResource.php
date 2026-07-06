<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\DoctorResource\Pages;
use App\Models\Doctor;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;

class DoctorResource extends SchedulingResource
{
    protected static ?string $model = Doctor::class;
    protected static ?string $navigationIcon = 'heroicon-o-user-plus';
    public static function getModelLabel(): string
    {
        return __('پزشک');
    }
    public static function getPluralModelLabel(): string
    {
        return __('پزشکان');
    }
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label(__('نام'))->required(),
            Forms\Components\TextInput::make('specialty')->label(__('تخصص')),
            Forms\Components\Select::make('user_id')
                ->label(__('کاربر پنل متصل (برای دریافت هشدارها)'))
                ->options(fn () => User::orderBy('name')->pluck('name', 'id'))
                ->searchable()
                ->nullable(),
            Forms\Components\Toggle::make('is_active')->label(__('فعال'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->label(__('نام'))->searchable(),
            Tables\Columns\TextColumn::make('specialty')->label(__('تخصص')),
            Tables\Columns\ToggleColumn::make('is_active')->label(__('فعال')),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDoctors::route('/'),
            'create' => Pages\CreateDoctor::route('/create'),
            'edit' => Pages\EditDoctor::route('/{record}/edit'),
        ];
    }
}
