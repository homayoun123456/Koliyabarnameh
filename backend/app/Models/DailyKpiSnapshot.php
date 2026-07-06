<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class DailyKpiSnapshot extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = ['kpi_date' => 'date', 'urine_output_achieved' => 'bool'];
}
