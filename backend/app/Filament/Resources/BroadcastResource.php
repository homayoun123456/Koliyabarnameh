<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Concerns\HasPanelPermission;
use App\Filament\Resources\BroadcastResource\Pages;
use App\Models\Broadcast;
use App\Models\PatientSegment;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** فاز ۱۱ — کمپین گروهی: سگمنت + کانال + زمان‌بندی + حالت زبان */
class BroadcastResource extends Resource
{
    use HasPanelPermission;

    protected static string $panelPermission = 'manage_broadcasts';

    protected static ?string $model = Broadcast::class;
    protected static ?string $navigationIcon = 'heroicon-o-megaphone';
    public static function getNavigationGroup(): ?string
    {
        return __('کمپین و سگمنت');
    }
    public static function getModelLabel(): string
    {
        return __('کمپین');
    }
    public static function getPluralModelLabel(): string
    {
        return __('کمپین‌های گروهی');
    }
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('title')->label(__('عنوان'))->required(),
            Forms\Components\Textarea::make('body')->label(__('متن پیام'))->rows(4)->required(),

            Forms\Components\Select::make('segment_id')
                ->label(__('سگمنت گیرندگان'))
                ->options(fn () => PatientSegment::pluck('name', 'id'))
                ->required()
                ->helperText(__('سگمنت را در بخش «سگمنت‌های بیماران» بسازید.')),

            Forms\Components\Select::make('channel')->label(__('کانال'))
                ->options(['sms' => 'پیامک', 'whatsapp' => 'واتس‌اپ', 'email' => 'ایمیل', 'push' => 'push اپ', 'inapp' => 'داخل اپ'])
                ->default('sms')->required(),

            Forms\Components\Select::make('language_mode')->label(__('حالت زبان'))
                ->options([
                    'per_recipient' => 'به زبان هر گیرنده (با ترجمه‌های ثبت‌شده)',
                    'fixed' => 'متن ثابت برای همه',
                ])
                ->default('per_recipient')->live()->required(),

            Forms\Components\Select::make('fixed_locale')->label(__('زبان متن ثابت'))
                ->options(['fa' => 'فارسی', 'tr' => 'Türkçe', 'en' => 'English', 'ar' => 'العربية', 'tk' => 'Türkmen'])
                ->visible(fn (Forms\Get $get) => $get('language_mode') === 'fixed'),

            Forms\Components\DateTimePicker::make('scheduled_at')
                ->label(__('زمان ارسال (خالی = ذخیره به‌صورت پیش‌نویس)'))
                ->seconds(false),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')->label(__('عنوان'))->searchable(),
                Tables\Columns\TextColumn::make('segment.name')->label(__('سگمنت')),
                Tables\Columns\TextColumn::make('channel')->label(__('کانال'))->badge(),
                Tables\Columns\TextColumn::make('status')->label(__('وضعیت'))->badge()
                    ->color(fn (string $state) => match ($state) {
                        'draft' => 'gray', 'scheduled' => 'info', 'sending' => 'warning',
                        'sent' => 'success', default => 'danger',
                    }),
                Tables\Columns\TextColumn::make('scheduled_at')->label(__('زمان‌بندی'))->dateTime('Y-m-d H:i'),
                Tables\Columns\TextColumn::make('recipients_count')->label(__('گیرندگان'))
                    ->counts('recipients'),
            ])
            ->actions([
                Tables\Actions\Action::make('send_now')
                    ->label(__('ارسال الان'))
                    ->icon('heroicon-o-paper-airplane')
                    ->requiresConfirmation()
                    ->visible(fn (Broadcast $record) => in_array($record->status, ['draft', 'scheduled'], true))
                    ->action(fn (Broadcast $record) => $record->update([
                        'status' => 'scheduled',
                        'scheduled_at' => now(),
                    ])),
                Tables\Actions\EditAction::make()
                    ->visible(fn (Broadcast $record) => $record->status === 'draft'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBroadcasts::route('/'),
            'create' => Pages\CreateBroadcast::route('/create'),
            'edit' => Pages\EditBroadcast::route('/{record}/edit'),
        ];
    }
}
