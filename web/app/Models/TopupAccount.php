<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TopupAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'channel',
        'provider_name',
        'account_name',
        'account_number',
        'logo_path',
        'instructions',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];
}
