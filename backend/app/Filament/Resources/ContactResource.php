<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Models\Contact;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * مدیریت مخاطب/بیمار — شامل تیک فردی «پاداش نقدی» با سه حالت:
 * پیروی از تنظیم سراسری | فعال برای این کاربر | غیرفعال برای این کاربر
 */
class ContactResource extends Resource
{
    use \App\Filament\Concerns\HasPanelPermission;

    protected static string $panelPermission = 'manage_contacts';

    protected static ?string $model = Contact::class;
    protected static ?string $navigationIcon = 'heroicon-o-users';
    public static function getModelLabel(): string
    {
        return __('بیمار/مخاطب');
    }
    public static function getPluralModelLabel(): string
    {
        return __('بیماران و مخاطبین');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('first_name')->label(__('نام')),
            Forms\Components\TextInput::make('last_name')->label(__('نام خانوادگی')),
            Forms\Components\TextInput::make('phone')->label(__('موبایل'))->tel(),
            Forms\Components\TextInput::make('email')->label(__('ایمیل'))->email(),
            Forms\Components\Select::make('locale')->label(__('زبان ترجیحی'))
                ->options(['fa' => 'فارسی', 'tr' => 'Türkçe', 'en' => 'English', 'ar' => 'العربية', 'tk' => 'Türkmen'])
                ->placeholder(__('پیش‌فرض مرکز')),
            Forms\Components\Select::make('type')->label(__('نوع'))
                ->options(['lead' => 'لید', 'patient' => 'بیمار', 'customer' => 'مشتری', 'subscriber' => 'مشترک اپ', 'companion' => 'همراه']),

            Forms\Components\Select::make('cash_rewards_enabled')
                ->label(__('پاداش نقدی/کیف پول برای این کاربر'))
                ->options([null => 'پیروی از تنظیم سراسری مرکز', 1 => 'فعال (اختصاصی)', 0 => 'غیرفعال (اختصاصی)'])
                ->placeholder(__('پیروی از تنظیم سراسری مرکز'))
                ->helperText(__('حالت اختصاصی، تنظیم سراسری tenant را برای همین کاربر override می‌کند.')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('first_name')->label(__('نام'))->searchable(),
                Tables\Columns\TextColumn::make('last_name')->label(__('نام خانوادگی'))->searchable(),
                Tables\Columns\TextColumn::make('phone')->label(__('موبایل'))->searchable(),
                Tables\Columns\TextColumn::make('type')->label(__('نوع'))->badge(),
                Tables\Columns\TextColumn::make('points_balance')->label(__('امتیاز')),
                Tables\Columns\IconColumn::make('cash_rewards_enabled')->label(__('نقدی'))
                    ->icon(fn ($state) => match ($state) {
                        true => 'heroicon-o-check-circle',
                        false => 'heroicon-o-x-circle',
                        default => 'heroicon-o-minus-circle',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')->label(__('نوع')),
                Tables\Filters\SelectFilter::make('locale')->label(__('زبان')),
            ])
            ->actions([
                Tables\Actions\Action::make('kpi')
                    ->label(__('داشبورد KPI'))
                    ->icon('heroicon-o-chart-bar')
                    ->url(fn (Contact $record) => static::getUrl('kpi', ['record' => $record])),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ContactResource\Pages\ListContacts::route('/'),
            'create' => ContactResource\Pages\CreateContact::route('/create'),
            'edit' => ContactResource\Pages\EditContact::route('/{record}/edit'),
            'kpi' => ContactResource\Pages\ContactKpi::route('/{record}/kpi'),
        ];
    }
}
