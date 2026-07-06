<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Affiliate extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
    protected $casts = ['commission_config_json' => 'array'];
}
