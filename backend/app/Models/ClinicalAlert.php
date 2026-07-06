<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ClinicalAlert extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = ['triggered_at' => 'datetime', 'resolved_at' => 'datetime', 'meta' => 'array'];
}
