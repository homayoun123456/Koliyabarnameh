<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AiAnalysis extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
    protected $casts = ['result_json' => 'array'];
}
