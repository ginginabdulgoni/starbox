<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdsItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_id',
        'index_no',
        'name',
        'description',
        'price',
        'original_price',
        'discount_percentage',
        'product_url',
        'short_url',
        'image',
        'rating',
        'sold_count',
        'shop_name',
        'shop_type',
        'affiliate_program',
        'keywords',
        'sort_by',
        'filters',
        'include_shortlink',
        'raw_json',
    ];

    protected $casts = [
        'keywords' => 'array',
        'sort_by' => 'array',
        'filters' => 'array',
        'include_shortlink' => 'boolean',
        'rating' => 'decimal:2',
        'price' => 'integer',
        'original_price' => 'integer',
        'sold_count' => 'integer',
        'discount_percentage' => 'integer',
    ];

    public function source()
    {
        return $this->belongsTo(AdsSource::class, 'source_id');
    }

    public function images()
    {
        return $this->hasMany(AdsImage::class, 'ads_item_id');
    }

    public function categories()
    {
        return $this->belongsToMany(AdsCategory::class, 'ads_item_category', 'ads_item_id', 'category_id');
    }
}
