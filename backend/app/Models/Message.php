<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
    protected $casts = ['sent_at' => 'datetime', 'delivered_at' => 'datetime', 'meta' => 'array'];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }
}
