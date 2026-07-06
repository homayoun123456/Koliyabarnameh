<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'hold_expires_at' => 'datetime',
        'status' => AppointmentStatus::class,
    ];

    /** رزروهایی که اسلات را اشغال می‌کنند (held منقضی‌شده حساب نمی‌شود) */
    public function scopeBlocking(Builder $q): Builder
    {
        return $q->whereIn('status', AppointmentStatus::blocking())
            ->where(function (Builder $q) {
                $q->where('status', '!=', AppointmentStatus::Held->value)
                    ->orWhere('hold_expires_at', '>', now());
            });
    }
}
