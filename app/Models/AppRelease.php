<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppRelease extends Model
{
    use HasFactory;

    protected $fillable = [
        'version',
        'channel',
        'changelog',
        'metadata',
        'mac_path',
        'linux_path',
        'windows_path',
        'mac_checksum',
        'linux_checksum',
        'windows_checksum',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];
}
