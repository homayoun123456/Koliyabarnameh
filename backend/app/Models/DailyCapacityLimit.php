<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class DailyCapacityLimit extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = ['effective_from' => 'date', 'effective_to' => 'date'];
}
