<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class CareTaskOccurrence extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
    protected $casts = ['due_at' => 'datetime'];

    public function task()
    {
        return $this->belongsTo(CarePlanTask::class, 'care_plan_task_id');
    }
}
