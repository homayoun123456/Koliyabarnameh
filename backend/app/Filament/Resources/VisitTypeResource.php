<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\VisitTypeResource\Pages;
use App\Models\Doctor;
use App\Models\VisitType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Tables;
use Filament\Tables\Table;

class VisitTypeResource extends SchedulingResource
{
    protected static ?string $model = VisitType::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $modelLabel = 'نوع ویزیت';
    protected static ?string $pluralModelLabel = 'انواع ویزیت';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('نام (مشاوره اولیه، پیگیری بعد از ESWL، ...)')
                ->required(),
            Forms\Components\Select::make('doctor_id')
                ->label('پزشک (خالی = همه پزشکان)')
                ->options(fn () => Doctor::pluck('name', 'id'))
                ->nullable(),
            Forms\Components\TextInput::make('duration_minutes')
                ->label('مدت هر ویزیت (دقیقه)')
                ->numeric()->minValue(5)->maxValue(240)->default(15)->required(),
            Forms\Components\TextInput::make('buffer_minutes')
                ->label('فاصله بین ویزیت‌ها (دقیقه)')
                ->numeric()->minValue(0)->maxValue(120)->default(0),
            Forms\Components\TextInput::make('price')->label('قیمت (ریال)')->numeric()->nullable(),
            Forms\Components\Toggle::make('is_active')->label('فعال')->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('name')->label('نام')->searchable(),
            Tables\Columns\TextColumn::make('doctor.name')->label('پزشک')->placeholder('همه'),
            Tables\Columns\TextColumn::make('duration_minutes')->label('مدت (دقیقه)'),
            Tables\Columns\TextColumn::make('price')->label('قیمت')->numeric(),
            Tables\Columns\ToggleColumn::make('is_active')->label('فعال'),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVisitTypes::route('/'),
            'create' => Pages\CreateVisitType::route('/create'),
            'edit' => Pages\EditVisitType::route('/{record}/edit'),
        ];
    }
}
