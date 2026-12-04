<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MikrotikDevice extends Model
{
    protected $table = 'mikrotik_devices';

    protected $fillable = [
        'user_id',
        'client_id',
        'device_id',
        'name',
        'host',
        'ssh_port',
        'web_port',
        'winbox_port',
        'username',
        'password',
        'note',
        'hostname',
        'platform',
        'last_synced_at',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
        'ssh_port'       => 'integer',
        'web_port'       => 'integer',
        'winbox_port'    => 'integer',
    ];

    protected $hidden = ['password'];

    // ── Encrypt password saat disimpan ─────────────────────────────────────
    public function setPasswordAttribute(?string $value): void
    {
        $this->attributes['password'] = $value ? encrypt($value) : null;
    }

    public function getPasswordAttribute(?string $value): ?string
    {
        if (! $value) return null;
        try { return decrypt($value); } catch (\Throwable) { return null; }
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
