<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\QualifyingEvent;
use App\Filament\Resources\RewardRuleResource\Pages;
use App\Models\RewardRule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * صفحه تنظیم قوانین پاداش — همان جایی که ادمین:
 * امتیاز، روزهای هدیه اشتراک (۳۰ تا ۳۶۵)، مبلغ نقدی و تیک فعال/غیرفعال هر rule را تنظیم می‌کند.
 */
class RewardRuleResource extends Resource
{
    use \App\Filament\Concerns\HasPanelPermission;

    protected static string $panelPermission = 'manage_rewards';

    protected static ?string $model = RewardRule::class;
    protected static ?string $navigationIcon = 'heroicon-o-gift';
    protected static ?string $navigationGroup = 'Referral و پاداش';
    protected static ?string $modelLabel = 'قانون پاداش';
    protected static ?string $pluralModelLabel = 'قوانین پاداش';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('qualifying_event')
                ->label('رویداد واجد شرایط')
                ->options(collect(QualifyingEvent::cases())
                    ->mapWithKeys(fn ($e) => [$e->value => $e->labelFa()]))
                ->required(),

            Forms\Components\Select::make('applies_to')
                ->label('پاداش به')
                ->options(['referrer' => 'معرف', 'referred' => 'دعوت‌شده', 'both' => 'هر دو'])
                ->default('referrer')
                ->required(),

            Forms\Components\TextInput::make('points')
                ->label('امتیاز')
                ->numeric()->minValue(0)->default(0)->required(),

            Forms\Components\TextInput::make('gift_subscription_days')
                ->label('روزهای اشتراک هدیه (۳۰ تا ۳۶۵)')
                ->numeric()->minValue(30)->maxValue(365)->default(30)->required()
                ->helperText('۱ ماه = ۳۰ | ۶ ماه = ۱۸۰ | ۱ سال = ۳۶۵'),

            Forms\Components\TextInput::make('cash_amount')
                ->label('مبلغ نقدی (ریال)')
                ->numeric()->minValue(0)->default(0)
                ->helperText('فقط وقتی واریز می‌شود که «پاداش نقدی» برای tenant یا آن کاربر فعال باشد.'),

            Forms\Components\Toggle::make('is_active')
                ->label('فعال')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('qualifying_event')
                    ->label('رویداد')
                    ->formatStateUsing(fn (string $state) => QualifyingEvent::from($state)->labelFa()),
                Tables\Columns\TextColumn::make('applies_to')->label('به'),
                Tables\Columns\TextColumn::make('points')->label('امتیاز'),
                Tables\Columns\TextColumn::make('gift_subscription_days')->label('روز هدیه'),
                Tables\Columns\TextColumn::make('cash_amount')->label('نقدی')->numeric(),
                Tables\Columns\ToggleColumn::make('is_active')->label('فعال'), // تیک سریع در جدول
            ])
            ->defaultSort('qualifying_event');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRewardRules::route('/'),
            'create' => Pages\CreateRewardRule::route('/create'),
            'edit' => Pages\EditRewardRule::route('/{record}/edit'),
        ];
    }
}
