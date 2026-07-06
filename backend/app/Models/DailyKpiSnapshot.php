<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class DailyKpiSnapshot extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    // ذخیره به‌صورت Y-m-d خالص تا مقایسه برابری روی sqlite (تست) و pg (تولید) یکسان باشد
    protected $casts = ['kpi_date' => 'date:Y-m-d', 'urine_output_achieved' => 'bool'];

    protected function kpiDate(): \Illuminate\Database\Eloquent\Casts\Attribute
    {
        return \Illuminate\Database\Eloquent\Casts\Attribute::make(
            set: fn ($value) => \Carbon\CarbonImmutable::parse($value)->format('Y-m-d'),
        );
    }
}
