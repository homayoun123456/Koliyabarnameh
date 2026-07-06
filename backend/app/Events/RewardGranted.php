<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Referral;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RewardGranted
{
    use Dispatchable, SerializesModels;

    public function __construct(public Referral $referral, public string $qualifyingEvent) {}
}
