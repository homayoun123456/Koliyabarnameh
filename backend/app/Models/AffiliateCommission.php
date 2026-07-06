<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AffiliateCommission extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
    protected $casts = ['paid_at' => 'datetime'];
}
