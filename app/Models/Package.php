<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'price_display',
        'billing_cycle',
        'billing_interval',
        'device_limit',
        'is_device_limit_unlimited',
        'limit_device_wa_gateway',
        'limit_auto_reply',
        'limit_broadcast_day',
        'limit_remox_connections',
        'allows_private_service',
        'allows_android_emulator',
        'allows_ios_simulator',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'device_limit' => 'integer',
        'limit_device_wa_gateway' => 'integer',
        'limit_auto_reply' => 'integer',
        'limit_broadcast_day' => 'integer',
        'limit_remox_connections' => 'integer',
        'billing_interval' => 'integer',
        'is_active' => 'boolean',
        'is_device_limit_unlimited' => 'boolean',
        'allows_private_service' => 'boolean',
        'allows_android_emulator' => 'boolean',
        'allows_ios_simulator' => 'boolean',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
