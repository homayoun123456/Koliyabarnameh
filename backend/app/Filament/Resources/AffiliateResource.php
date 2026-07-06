<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Concerns\HasPanelPermission;
use App\Filament\Resources\AffiliateResource\Pages;
use App\Models\Affiliate;
use App\Models\AffiliateCommission;
use App\Models\Referral;
use App\Models\ReferralClick;
use App\Models\ReferralCode;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * فاز ۱۴.۵ — مدیریت افیلیت‌های حرفه‌ای (پزشک معرف/اینفلوئنسر/کلینیک همکار)
 * + ستون‌های کلیک/تبدیل/کمیسیون برای دید سریع عملکرد.
 */
class AffiliateResource extends Resource
{
    use HasPanelPermission;

    protected static string $panelPermission = 'manage_affiliates';

    protected static ?string $model = Affiliate::class;
    protected static ?string $navigationIcon = 'heroicon-o-briefcase';
    public static function getNavigationGroup(): ?string
    {
        return __('Referral و پاداش');
    }
    public static function getModelLabel(): string
    {
        return __('افیلیت');
    }
    public static function getPluralModelLabel(): string
    {
        return __('افیلیت‌ها');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label(__('نام'))->required(),
            Forms\Components\Select::make('type')->label(__('نوع'))
                ->options(['doctor' => 'پزشک معرف', 'influencer' => 'اینفلوئنسر', 'clinic' => 'کلینیک همکار', 'other' => 'سایر'])
                ->default('doctor')->required(),

            Forms\Components\Select::make('commission_model')->label(__('مدل کمیسیون'))
                ->options(['percent' => 'درصدی از مبلغ', 'fixed' => 'مبلغ ثابت per رویداد', 'tiered' => 'پلکانی ماهانه'])
                ->default('percent')->live()->required(),

            Forms\Components\TextInput::make('commission_config_json.percent')
                ->label(__('درصد کمیسیون'))->numeric()->minValue(0)->maxValue(100)
                ->visible(fn (Forms\Get $get) => $get('commission_model') === 'percent'),
            Forms\Components\TextInput::make('commission_config_json.fixed')
                ->label(__('مبلغ ثابت (ریال)'))->numeric()->minValue(0)
                ->visible(fn (Forms\Get $get) => $get('commission_model') === 'fixed'),
            Forms\Components\Repeater::make('commission_config_json.tiers')
                ->label(__('پله‌های ماهانه'))
                ->schema([
                    Forms\Components\TextInput::make('min_referrals')->label(__('از چند معرفی در ماه'))->numeric()->required(),
                    Forms\Components\TextInput::make('amount')->label(__('مبلغ هر معرفی (ریال)'))->numeric()->required(),
                ])
                ->visible(fn (Forms\Get $get) => $get('commission_model') === 'tiered')
                ->columns(2),

            Forms\Components\TextInput::make('payout_method')->label(__('روش تسویه (کارت/شبا/...)')),
            Forms\Components\Select::make('status')->label(__('وضعیت'))
                ->options(['active' => 'فعال', 'paused' => 'متوقف', 'terminated' => 'خاتمه‌یافته'])
                ->default('active'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(__('نام'))->searchable(),
                Tables\Columns\TextColumn::make('type')->label(__('نوع'))->badge(),
                Tables\Columns\TextColumn::make('commission_model')->label(__('مدل')),
                Tables\Columns\TextColumn::make('clicks')->label(__('کلیک'))
                    ->state(fn (Affiliate $record) => ReferralClick::whereIn(
                        'referral_code_id',
                        ReferralCode::where('owner_type', 'affiliate')->where('owner_id', $record->id)->pluck('id'),
                    )->count()),
                Tables\Columns\TextColumn::make('conversions')->label(__('تبدیل'))
                    ->state(fn (Affiliate $record) => Referral::where('referrer_type', 'affiliate')
                        ->where('referrer_id', $record->id)->count()),
                Tables\Columns\TextColumn::make('commissions_sum')->label(__('کمیسیون کل (ریال)'))
                    ->state(fn (Affiliate $record) => number_format(
                        (int) AffiliateCommission::where('affiliate_id', $record->id)->sum('amount'),
                    )),
                Tables\Columns\TextColumn::make('status')->label(__('وضعیت'))->badge()
                    ->color(fn (string $state) => $state === 'active' ? 'success' : 'gray'),
            ])
            ->actions([
                Tables\Actions\Action::make('make_code')
                    ->label(__('ساخت کد/لینک دعوت'))
                    ->icon('heroicon-o-link')
                    ->visible(fn (Affiliate $record) => ! ReferralCode::where('owner_type', 'affiliate')
                        ->where('owner_id', $record->id)->exists())
                    ->action(function (Affiliate $record): void {
                        ReferralCode::generateFor('affiliate', $record->id, $record->tenant_id);
                    }),
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAffiliates::route('/'),
            'create' => Pages\CreateAffiliate::route('/create'),
            'edit' => Pages\EditAffiliate::route('/{record}/edit'),
        ];
    }
}
