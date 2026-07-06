<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ApiKey extends Model
{
    protected $guarded = [];
    protected $casts = ['scopes' => 'array', 'is_active' => 'bool', 'last_used_at' => 'datetime'];

    /** کلید فقط یک‌بار هنگام ساخت نمایش داده می‌شود؛ در DB فقط hash می‌ماند */
    public static function issue(int $tenantId, string $name): array
    {
        $plain = 'cpk_' . Str::random(40);
        $key = self::create([
            'tenant_id' => $tenantId,
            'name' => $name,
            'key_hash' => hash('sha256', $plain),
        ]);

        return ['model' => $key, 'plain' => $plain];
    }
}
