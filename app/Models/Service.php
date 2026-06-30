<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Service extends Model
{
    use HasFactory;

    protected $fillable = [
        'slug',
        'name',
        'category',
        'url',
        'icon_path',
        'description',
        'is_active',
        'sort_order',
        'meta',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'meta' => 'array',
        'sort_order' => 'integer',
    ];

    protected $appends = [
        'icon_url',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getIconUrlAttribute(): ?string
    {
        if (! $this->icon_path) {
            return null;
        }

        $path = ltrim($this->icon_path, '/');

        if (Str::startsWith($path, ['http://', 'https://', '//', 'data:'])) {
            return $this->icon_path;
        }

        if (Str::startsWith($path, 'storage/')) {
            return asset($path);
        }

        $publicDisk = Storage::disk('public');

        if ($publicDisk->exists($path)) {
            return $publicDisk->url($path);
        }

        if (file_exists(public_path($path))) {
            return asset($path);
        }

        if (Storage::exists($path)) {
            return asset('storage/'.$path);
        }

        return null;
    }
}
