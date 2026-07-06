<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Builder;

/**
 * فاز ۱۱ — تبدیل criteria_json سگمنت به کوئری امن (whitelist-based).
 *
 * نمونه criteria_json:
 * {
 *   "locale": "ar",
 *   "country_code": "IQ",
 *   "type": "patient",
 *   "days_after_eswl": {"between": [1, 7]},
 *   "urine_kpi_yesterday": {"lt": 2000},
 *   "adherence_yesterday": {"lt": 60},
 *   "has_active_care_plan": true,
 *   "min_points": 50,
 *   "no_stone_photo_days": 5
 * }
 *
 * هیچ کلید ناشناخته‌ای اجرا نمی‌شود (جلوگیری از injection در فیلترهای داینامیک).
 */
class SegmentQueryBuilder
{
    public function build(array $criteria): Builder
    {
        $q = Contact::query()->where('status', 'active');

        foreach ($criteria as $key => $value) {
            match ($key) {
                'locale' => $q->where('locale', $value),
                'country_code' => $q->where('country_code', $value),
                'city' => $q->where('city', $value),
                'type' => $q->where('type', $value),
                'tag' => $q->whereJsonContains('tags', $value),
                'min_points' => $q->where('points_balance', '>=', (int) $value),

                'has_active_care_plan' => $q->whereHas('carePlans', fn ($c) => $c->where('status', 'active'), $value ? '>=' : '<', 1),

                // روز چندم بعد از ESWL (بر اساس starts_on برنامه فعال)
                'days_after_eswl' => $q->whereHas('carePlans', function ($c) use ($value): void {
                    $c->where('status', 'active');
                    if (isset($value['between'])) {
                        [$from, $to] = $value['between'];
                        $c->whereBetween('starts_on', [now()->subDays((int) $to)->toDateString(), now()->subDays((int) $from)->toDateString()]);
                    }
                }),

                // KPI ادرار دیروز کمتر از حد
                'urine_kpi_yesterday' => $q->whereHas('carePlans.kpiSnapshots', function ($s) use ($value): void {
                    $s->where('kpi_date', now()->subDay()->toDateString());
                    if (isset($value['lt'])) {
                        $s->where('urine_output_total_ml', '<', (int) $value['lt']);
                    }
                    if (isset($value['achieved'])) {
                        $s->where('urine_output_achieved', (bool) $value['achieved']);
                    }
                }),

                'adherence_yesterday' => $q->whereHas('carePlans.kpiSnapshots', function ($s) use ($value): void {
                    $s->where('kpi_date', now()->subDay()->toDateString());
                    if (isset($value['lt'])) {
                        $s->where('adherence_percent', '<', (float) $value['lt']);
                    }
                }),

                // بیمارانی که X روز است عکس سنگ نداده‌اند (و برنامه فعال دارند)
                'no_stone_photo_days' => $q->whereHas('carePlans', fn ($c) => $c->where('status', 'active')
                    ->whereDoesntHave('stonePassageReports', fn ($r) => $r->where('reported_at', '>=', now()->subDays((int) $value)))),

                default => null, // کلید ناشناخته → نادیده گرفته می‌شود
            };
        }

        return $q;
    }

    public function count(array $criteria): int
    {
        return $this->build($criteria)->count();
    }
}
