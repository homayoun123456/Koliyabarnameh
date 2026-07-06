<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ReferralCode extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = ['is_active' => 'bool'];

    public static function generateFor(string $ownerType, int $ownerId, int $tenantId): self
    {
        return self::create([
            'tenant_id' => $tenantId,
            'owner_type' => $ownerType,
            'owner_id' => $ownerId,
            'code' => strtoupper(Str::random(8)),
            'link_slug' => Str::lower(Str::random(10)),
        ]);
    }
}
