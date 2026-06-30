<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RemoxConnection extends Model
{
    protected $fillable = [
        'user_id',
        'uuid',
        'name',
        'type',
        'host',
        'port',
        'username',
        'password',
        'private_key',
        'group',
    ];

    protected $hidden = ['password', 'private_key'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
