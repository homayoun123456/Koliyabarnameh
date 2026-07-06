<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SurveyResponse extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
    protected $casts = ['answers_json' => 'array'];
}
