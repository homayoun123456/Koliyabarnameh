<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\DailyKpiSnapshot;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DailyUrineKpiCalculated
{
    use Dispatchable, SerializesModels;

    public function __construct(public DailyKpiSnapshot $snapshot) {}
}
