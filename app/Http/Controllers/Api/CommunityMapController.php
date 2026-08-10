<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommunityMapController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $points = Device::query()
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->where('location_visible', true)
            // Hanya tampilkan instalasi StarBox yang masih mengirim heartbeat
            // dalam 24 jam terakhir. Lokasi lama tetap tersimpan dan akan tampil
            // kembali ketika aplikasi aktif serta mengirim laporan berikutnya.
            ->where('reported_at', '>=', now()->subDay())
            ->orderByDesc('reported_at')
            ->limit(5000)
            ->get(['id', 'latitude', 'longitude', 'reported_at'])
            ->map(fn (Device $device) => [
                'id' => $device->id,
                'latitude' => (float) $device->latitude,
                'longitude' => (float) $device->longitude,
                'updated_at' => optional($device->reported_at)->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'total' => $points->count(),
            'points' => $points,
        ]);
    }
}
