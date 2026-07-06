<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class DirectMessage extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
    protected $casts = ['sent_at' => 'datetime', 'meta' => 'array'];
}
