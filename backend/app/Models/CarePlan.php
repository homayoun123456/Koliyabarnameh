<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CarePlan extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'meta' => 'array'];

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(CarePlanTask::class);
    }

    public function kpiSnapshots(): HasMany
    {
        return $this->hasMany(DailyKpiSnapshot::class);
    }

    public function wakeWindow()
    {
        return $this->hasOne(PatientWakeWindow::class);
    }

    public function stonePassageReports(): HasMany
    {
        return $this->hasMany(StonePassageReport::class);
    }
}
