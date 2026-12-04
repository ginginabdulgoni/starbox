<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'reported_at',
        'app_version',
        'user_agent',
        'platform',
        'release',
        'hostname',
        'username',
        'arch',
        'cpu',
        'cpu_cores',
        'total_mem',
        'free_mem',
        'uptime_seconds',
        'machine_id',
        'remote_client_id',
        'locale',
        'time_zone',
        'ip_addresses',
        'mac_addresses',
        'devices_total',
        'android_emulators_total',
        'basic_payload',
        'network_payload',
        'devices_payload',
        'android_emulators_payload',
        'whatsapp_gateway_payload',
        'adb_remote_payload',
        'remox_payload',
        'latitude',
        'longitude',
        'location_accuracy_m',
        'location_updated_at',
        'location_visible',
    ];

    protected $casts = [
        'reported_at' => 'datetime',
        'devices_total' => 'integer',
        'android_emulators_total' => 'integer',
        'ip_addresses' => 'array',
        'mac_addresses' => 'array',
        'basic_payload' => 'array',
        'network_payload' => 'array',
        'devices_payload' => 'array',
        'android_emulators_payload' => 'array',
        'whatsapp_gateway_payload' => 'array',
        'adb_remote_payload' => 'array',
        'remox_payload' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
        'location_accuracy_m' => 'integer',
        'location_updated_at' => 'datetime',
        'location_visible' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
