<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Wallet extends Model
{
    use BelongsToTenant;

    protected $guarded = [];

    protected $casts = ['is_locked' => 'bool'];

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    /** واریز اتمیک با قفل ردیف - جلوگیری از race condition */
    public function credit(int $amount, string $reason, ?string $refType = null, ?int $refId = null): WalletTransaction
    {
        return DB::transaction(function () use ($amount, $reason, $refType, $refId) {
            $wallet = self::lockForUpdate()->findOrFail($this->id);
            $wallet->balance += $amount;
            $wallet->save();

            return $wallet->transactions()->create([
                'direction' => 'credit',
                'amount' => $amount,
                'reason' => $reason,
                'reference_type' => $refType,
                'reference_id' => $refId,
                'balance_after' => $wallet->balance,
            ]);
        });
    }
}
