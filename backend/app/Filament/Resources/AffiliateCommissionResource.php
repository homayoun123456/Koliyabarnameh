<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Concerns\HasPanelPermission;
use App\Filament\Resources\AffiliateCommissionResource\Pages;
use App\Models\AffiliateCommission;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * فاز ۱۴.۵ — مدیریت کمیسیون‌ها با چرخه pending → approved → paid.
 * تأیید دستی برای ضدتقلب؛ «پرداخت» فقط بعد از تأیید.
 */
class AffiliateCommissionResource extends Resource
{
    use HasPanelPermission;

    protected static string $panelPermission = 'manage_affiliates';

    protected static ?string $model = AffiliateCommission::class;
    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    public static function getNavigationGroup(): ?string
    {
        return __('Referral و پاداش');
    }
    public static function getModelLabel(): string
    {
        return __('کمیسیون افیلیت');
    }
    public static function getPluralModelLabel(): string
    {
        return __('کمیسیون‌های افیلیت');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('affiliate.name')->label(__('افیلیت'))->searchable(),
                Tables\Columns\TextColumn::make('source_event')->label(__('رویداد'))->badge(),
                Tables\Columns\TextColumn::make('amount')->label(__('مبلغ (ریال)'))
                    ->formatStateUsing(fn ($state) => number_format((int) $state)),
                Tables\Columns\TextColumn::make('status')->label(__('وضعیت'))->badge()
                    ->color(fn (string $state) => match ($state) {
                        'pending' => 'warning', 'approved' => 'info', 'paid' => 'success', default => 'danger',
                    }),
                Tables\Columns\TextColumn::make('created_at')->label(__('ایجاد'))->dateTime('Y-m-d'),
                Tables\Columns\TextColumn::make('paid_at')->label(__('پرداخت'))->dateTime('Y-m-d H:i')->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->label(__('وضعیت'))
                    ->options(['pending' => 'در انتظار', 'approved' => 'تأییدشده', 'paid' => 'پرداخت‌شده', 'rejected' => 'ردشده']),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label(__('تأیید'))
                    ->icon('heroicon-o-check-circle')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (AffiliateCommission $record) => $record->status === 'pending')
                    ->action(fn (AffiliateCommission $record) => $record->update([
                        'status' => 'approved',
                        'approved_by' => auth()->id(),
                    ])),
                Tables\Actions\Action::make('pay')
                    ->label(__('پرداخت'))
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(__('پرداخت خارج از سیستم انجام و اینجا ثبت می‌شود.'))
                    ->visible(fn (AffiliateCommission $record) => $record->status === 'approved')
                    ->action(fn (AffiliateCommission $record) => $record->update([
                        'status' => 'paid',
                        'paid_at' => now(),
                    ])),
                Tables\Actions\Action::make('reject')
                    ->label(__('رد'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (AffiliateCommission $record) => $record->status === 'pending')
                    ->action(fn (AffiliateCommission $record) => $record->update(['status' => 'rejected'])),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAffiliateCommissions::route('/'),
        ];
    }
}
