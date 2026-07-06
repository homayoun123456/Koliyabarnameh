<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** لیست انتظار ویزیت — وقتی اسلاتی آزاد شود به اولین نفر منطبق پیشنهاد می‌شود */
class AppointmentWaitlist extends Model
{
    use BelongsToTenant;

    protected $table = 'appointment_waitlist';

    protected $guarded = [];

    protected $casts = [
        'preferred_from' => 'date',
        'preferred_to' => 'date',
        'notified_at' => 'datetime',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
