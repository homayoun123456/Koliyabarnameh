<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SurveyRequest extends Model
{
    use BelongsToTenant;

    protected $guarded = [];
    protected $casts = ['scheduled_for' => 'datetime', 'sent_at' => 'datetime', 'completed_at' => 'datetime'];

    public function survey()
    {
        return $this->belongsTo(Survey::class);
    }

    public function contact()
    {
        return $this->belongsTo(Contact::class);
    }
}
