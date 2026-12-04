<?php

namespace App\Support;

use App\Models\Device;
use Illuminate\Support\Facades\Cache;

/**
 * Statistik komunitas untuk landing page dan GET /api/community/stats.
 *
 * Satu baris `devices` = satu instalasi StarBox (machine_id unik). Peta publik
 * hanya memakai lokasi yang diizinkan pengguna (location_visible), dibulatkan
 * ke grid GRID_DEGREES (±28 km) dan hanya menampilkan jumlah per grid, tanpa
 * ID atau koordinat asli.
 */
class CommunityStats
{
    public const CACHE_KEY = 'community-stats:v1';

    public const CACHE_SECONDS = 600;

    public const GRID_DEGREES = 0.25;

    public const ACTIVE_DAYS = 30;

    public static function get(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_SECONDS, fn () => self::compute());
    }

    public static function compute(): array
    {
        $activeSince = now()->subDays(self::ACTIVE_DAYS);
        $onlineSince = now()->subDay();

        $clusters = [];
        Device::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('location_visible', true)
            ->where('reported_at', '>=', $activeSince)
            ->select(['id', 'latitude', 'longitude', 'reported_at'])
            ->chunkById(1000, function ($devices) use (&$clusters, $onlineSince) {
                foreach ($devices as $device) {
                    $row = (int) floor($device->latitude / self::GRID_DEGREES);
                    $col = (int) floor($device->longitude / self::GRID_DEGREES);
                    $key = "{$row}:{$col}";
                    $clusters[$key] ??= [
                        'lat' => round(($row + 0.5) * self::GRID_DEGREES, 4),
                        'lng' => round(($col + 0.5) * self::GRID_DEGREES, 4),
                        'count' => 0,
                        'online' => 0,
                    ];
                    $clusters[$key]['count']++;
                    if ($device->reported_at && $device->reported_at->gte($onlineSince)) {
                        $clusters[$key]['online']++;
                    }
                }
            });

        $clusters = array_values($clusters);
        usort($clusters, fn ($a, $b) => $b['count'] <=> $a['count']);

        return [
            'totals' => [
                'installations' => Device::query()->count(),
                'active_30d' => Device::query()->where('reported_at', '>=', $activeSince)->count(),
                'online_24h' => Device::query()->where('reported_at', '>=', $onlineSince)->count(),
                'managed_devices' => (int) Device::query()
                    ->where('reported_at', '>=', $activeSince)
                    ->sum('devices_total'),
                'regions' => count($clusters),
            ],
            'clusters' => $clusters,
            'grid_km' => (int) round(self::GRID_DEGREES * 111),
            'generated_at' => now()->toIso8601String(),
        ];
    }
}
