<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** تصویر پیوست گزارش دفع سنگ (child بدون tenant_id — از طریق گزارش ایزوله است) */
class StoneReportImage extends Model
{
    protected $guarded = [];

    public function report(): BelongsTo
    {
        return $this->belongsTo(StonePassageReport::class, 'stone_passage_report_id');
    }
}
