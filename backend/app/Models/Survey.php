<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Survey extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
    protected $casts = ['questions_json' => 'array', 'is_active' => 'bool'];
}
