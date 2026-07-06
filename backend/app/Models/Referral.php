<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Referral extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = [
        'rewarded_events' => 'array',
        'meta' => 'array',
        'attributed_at' => 'datetime',
        'attribution_expires_at' => 'datetime',
    ];

    public function referredContact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'referred_contact_id');
    }

    public function code(): BelongsTo
    {
        return $this->belongsTo(ReferralCode::class, 'referral_code_id');
    }

    public function isWithinAttributionWindow(): bool
    {
        return now()->lte($this->attribution_expires_at);
    }

    public function alreadyRewardedFor(string $event): bool
    {
        return in_array($event, $this->rewarded_events ?? [], true);
    }
}
