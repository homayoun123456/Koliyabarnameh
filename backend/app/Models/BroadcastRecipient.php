<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BroadcastRecipient extends Model
{
    protected $guarded = [];
    protected $casts = ['delivered_at' => 'datetime', 'read_at' => 'datetime'];
}
