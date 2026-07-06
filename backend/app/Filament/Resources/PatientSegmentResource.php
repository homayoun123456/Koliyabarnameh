<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Concerns\HasPanelPermission;
use App\Filament\Resources\PatientSegmentResource\Pages;
use App\Models\PatientSegment;
use App\Services\SegmentQueryBuilder;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * فاز ۱۱ — Segment Builder بصری.
 * فیلدهای فرم مستقیم داخل criteria_json ذخیره می‌شوند (whitelist همان SegmentQueryBuilder)
 * و «پیش‌نمایش تعداد» به‌صورت زنده از SegmentQueryBuilder::count می‌آید.
 */
class PatientSegmentResource extends Resource
{
    use HasPanelPermission;

    protected static string $panelPermission = 'manage_broadcasts';

    protected static ?string $model = PatientSegment::class;
    protected static ?string $navigationIcon = 'heroicon-o-funnel';
    public static function getNavigationGroup(): ?string
    {
        return __('کمپین و سگمنت');
    }
    public static function getModelLabel(): string
    {
        return __('سگمنت بیماران');
    }
    public static function getPluralModelLabel(): string
    {
        return __('سگمنت‌های بیماران');
    }
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label(__('نام سگمنت'))->required(),
            Forms\Components\Textarea::make('description')->label(__('توضیح'))->rows(2),

            Forms\Components\Section::make('معیارها')
                ->description(__('فقط معیارهای پرشده اعمال می‌شوند؛ ترکیب معیارها یعنی AND.'))
                ->schema([
                    Forms\Components\Select::make('criteria_json.locale')->label(__('زبان بیمار'))
                        ->options(['fa' => 'فارسی', 'tr' => 'Türkçe', 'en' => 'English', 'ar' => 'العربية', 'tk' => 'Türkmen'])
                        ->live()->nullable(),
                    Forms\Components\TextInput::make('criteria_json.country_code')->label(__('کد کشور (IR/TR/IQ...)'))
                        ->maxLength(2)->live(onBlur: true)->nullable(),
                    Forms\Components\TextInput::make('criteria_json.city')->label(__('شهر'))->live(onBlur: true)->nullable(),
                    Forms\Components\Select::make('criteria_json.type')->label(__('نوع مخاطب'))
                        ->options(['lead' => 'لید', 'patient' => 'بیمار', 'customer' => 'مشتری', 'subscriber' => 'مشترک اپ'])
                        ->live()->nullable(),
                    Forms\Components\TextInput::make('criteria_json.tag')->label(__('تگ'))->live(onBlur: true)->nullable(),
                    Forms\Components\TextInput::make('criteria_json.min_points')->label(__('حداقل امتیاز'))
                        ->numeric()->live(onBlur: true)->nullable(),

                    Forms\Components\Toggle::make('criteria_json.has_active_care_plan')
                        ->label(__('برنامه مراقبت فعال دارد'))->live()
                        ->dehydrateStateUsing(fn ($state) => $state ? true : null),

                    Forms\Components\Fieldset::make('روزِ بعد از ESWL')->schema([
                        Forms\Components\TextInput::make('criteria_json.days_after_eswl.between.0')
                            ->label(__('از روز'))->numeric()->live(onBlur: true)->nullable(),
                        Forms\Components\TextInput::make('criteria_json.days_after_eswl.between.1')
                            ->label(__('تا روز'))->numeric()->live(onBlur: true)->nullable(),
                    ]),

                    Forms\Components\TextInput::make('criteria_json.urine_kpi_yesterday.lt')
                        ->label(__('KPI ادرار دیروز کمتر از (ml)'))
                        ->numeric()->live(onBlur: true)->nullable(),
                    Forms\Components\TextInput::make('criteria_json.adherence_yesterday.lt')
                        ->label(__('پایبندی دیروز کمتر از (%)'))
                        ->numeric()->live(onBlur: true)->nullable(),
                    Forms\Components\TextInput::make('criteria_json.no_stone_photo_days')
                        ->label(__('X روز بدون عکس سنگ'))
                        ->numeric()->live(onBlur: true)->nullable(),
                ])->columns(2),

            Forms\Components\Placeholder::make('preview_count')
                ->label(__('پیش‌نمایش تعداد اعضای سگمنت'))
                ->content(function (Get $get): string {
                    $criteria = static::cleanCriteria($get('criteria_json') ?? []);

                    return app(SegmentQueryBuilder::class)->count($criteria) . ' نفر';
                }),
        ])->columns(1);
    }

    /** حذف مقادیر خالی تا کلیدهای null وارد کوئری نشوند */
    public static function cleanCriteria(array $criteria): array
    {
        $clean = [];

        foreach ($criteria as $key => $value) {
            if (is_array($value)) {
                $value = static::cleanCriteria($value);
                if ($value === []) {
                    continue;
                }
            }
            if ($value === null || $value === '' || $value === false) {
                continue;
            }
            $clean[$key] = $value;
        }

        // between ناقص (فقط از یا فقط تا) معتبر نیست
        if (isset($clean['days_after_eswl']['between']) && count($clean['days_after_eswl']['between']) < 2) {
            unset($clean['days_after_eswl']);
        }

        return $clean;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(__('نام'))->searchable(),
                Tables\Columns\TextColumn::make('members_count')->label(__('اعضا (الان)'))
                    ->state(fn (PatientSegment $record) => app(SegmentQueryBuilder::class)
                        ->count($record->criteria_json ?? [])),
                Tables\Columns\TextColumn::make('created_at')->label(__('ساخت'))->date(),
            ])
            ->actions([Tables\Actions\EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPatientSegments::route('/'),
            'create' => Pages\CreatePatientSegment::route('/create'),
            'edit' => Pages\EditPatientSegment::route('/{record}/edit'),
        ];
    }
}
