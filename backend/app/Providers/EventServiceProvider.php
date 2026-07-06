<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\ClinicalAlertTriggered;
use App\Events\DailyUrineKpiMissed;
use App\Events\RewardGranted;
use App\Listeners\NotifyOnClinicalAlert;
use App\Listeners\NotifyOnDailyUrineKpiMissed;
use App\Listeners\NotifyOnRewardGranted;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        DailyUrineKpiMissed::class => [NotifyOnDailyUrineKpiMissed::class],
        ClinicalAlertTriggered::class => [NotifyOnClinicalAlert::class],
        RewardGranted::class => [NotifyOnRewardGranted::class],
    ];
}
