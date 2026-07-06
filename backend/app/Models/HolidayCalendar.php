<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HolidayCalendar extends Model
{
    protected $guarded = [];
    protected $casts = ['holiday_date' => 'date', 'is_recurring' => 'bool'];
}
