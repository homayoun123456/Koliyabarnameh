<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class PatientSegment extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
    protected $casts = ['criteria_json' => 'array', 'is_dynamic' => 'bool'];
}
