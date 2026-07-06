<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Reward extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = ['granted_at' => 'datetime', 'expires_at' => 'datetime'];
}
