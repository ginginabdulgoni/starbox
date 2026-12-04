<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdsCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
    ];

    public function items()
    {
        return $this->belongsToMany(AdsItem::class, 'ads_item_category', 'category_id', 'ads_item_id');
    }
}
