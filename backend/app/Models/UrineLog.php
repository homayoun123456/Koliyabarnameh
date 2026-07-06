<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class UrineLog extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = [
        'logged_at' => 'datetime',
        'has_blood' => 'bool',
        'has_burning' => 'bool',
    ];
}
