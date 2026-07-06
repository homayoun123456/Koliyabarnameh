<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Broadcast extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
    protected $casts = ['scheduled_at' => 'datetime', 'sent_at' => 'datetime'];

    public function segment()
    {
        return $this->belongsTo(PatientSegment::class, 'segment_id');
    }

    public function recipients()
    {
        return $this->hasMany(BroadcastRecipient::class);
    }
}
