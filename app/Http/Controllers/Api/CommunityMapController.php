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
            ->where('location_updated_at', '>=', now()->subDays(180))
            ->orderByDesc('location_updated_at')
            ->limit(5000)
            ->get(['id', 'latitude', 'longitude', 'location_updated_at'])
            ->map(fn (Device $device) => [
                'id' => $device->id,
                'latitude' => (float) $device->latitude,
                'longitude' => (float) $device->longitude,
                'updated_at' => optional($device->location_updated_at)->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'total' => $points->count(),
            'points' => $points,
        ]);
    }
}
