<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** پاسخ بیمار به یک occurrence از task برنامه مراقبت (آفلاین‌محور با client_uuid) */
class CareTaskResponse extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = [
        'responded_at' => 'datetime',
        'data' => 'array',
        'synced_offline' => 'bool',
    ];

    public function occurrence(): BelongsTo
    {
        return $this->belongsTo(CareTaskOccurrence::class, 'care_task_occurrence_id');
    }
}
