<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Package;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'include_inactive' => ['nullable', 'boolean'],
        ]);

        $query = Package::query();

        if (! $request->boolean('include_inactive')) {
            $query->where('is_active', true);
        }

        $packages = $query
            ->orderBy('price')
            ->orderBy('name')
            ->get()
            ->map(fn ($package) => $this->packagePayload($package));

        return response()->json([
            'data' => $packages,
        ]);
    }

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $user->loadMissing('package');

        return response()->json([
            'package' => $this->packagePayload($user->package),
            'package_expires_at' => optional($user->package_expires_at)->toIso8601String(),
        ]);
    }

    private function packagePayload(?Package $package): ?array
    {
        if (! $package) {
            return null;
        }

        return [
            'id' => $package->id,
            'name' => $package->name,
            'description' => $package->description,
            'price' => $package->price,
            'price_display' => $package->price_display,
            'billing_cycle' => $package->billing_cycle,
            'billing_interval' => $package->billing_interval,
            'device_limit' => $package->is_device_limit_unlimited ? null : $package->device_limit,
            'is_device_limit_unlimited' => (bool) $package->is_device_limit_unlimited,
            'allows_private_service' => (bool) $package->allows_private_service,
            'allows_android_emulator' => (bool) $package->allows_android_emulator,
            'allows_ios_simulator' => (bool) $package->allows_ios_simulator,
            'limit_device_wa_gateway' => $package->limit_device_wa_gateway,
            'limit_auto_reply' => $package->limit_auto_reply,
            'limit_broadcast_day' => $package->limit_broadcast_day,
            'is_active' => (bool) $package->is_active,
        ];
    }
}
