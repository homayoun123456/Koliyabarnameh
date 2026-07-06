<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
    protected $casts = ['due_at' => 'datetime', 'completed_at' => 'datetime', 'meta' => 'array'];
}
