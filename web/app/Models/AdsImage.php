<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdsImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'ads_item_id',
        'url',
        'type',
    ];

    public function item()
    {
        return $this->belongsTo(AdsItem::class, 'ads_item_id');
    }
}
