<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\ClinicalAlert;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ClinicalAlertTriggered
{
    use Dispatchable, SerializesModels;

    public function __construct(public ClinicalAlert $alert) {}
}
