<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Wallet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'balance',
        'points',
        'wallet_number',
    ];

    protected $casts = [
        'balance' => 'integer',
        'points' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Wallet $wallet) {
            if (! $wallet->wallet_number) {
                $wallet->wallet_number = self::generateWalletNumber();
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(WalletHistory::class);
    }

    private static function generateWalletNumber(): string
    {
        return 'WLT-'.Str::upper(Str::uuid()->toString());
    }
}
