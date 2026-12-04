<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Package;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DeviceReportController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'timestamp' => ['required', 'date'],
            'appVersion' => ['required', 'string', 'max:191'],
            'userAgent' => ['required', 'string'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'locationAccuracyM' => ['nullable', 'integer', 'min:0'],
            'locationVisible' => ['nullable', 'boolean'],
            'event' => ['nullable', 'string', 'max:191'],
            'action' => ['nullable', 'string', 'max:191'],
            'machineId' => ['required_without:basic.machineId', 'string', 'max:191'],
            'count' => ['nullable', 'integer'],
            'uid' => ['nullable', 'string', 'max:191'],
            'device' => ['nullable', 'array'],
            'basic' => ['nullable', 'array'],
            'basic.platform' => ['nullable', 'string', 'max:191'],
            'basic.release' => ['nullable', 'string', 'max:191'],
            'basic.hostname' => ['nullable', 'string', 'max:191'],
            'basic.username' => ['nullable', 'string', 'max:191'],
            'basic.arch' => ['nullable', 'string', 'max:191'],
            'basic.cpus' => ['nullable', 'string', 'max:191'],
            'basic.cpuCores' => ['nullable', 'integer'],
            'basic.totalMem' => ['nullable', 'integer'],
            'basic.freeMem' => ['nullable', 'integer'],
            'basic.machineId' => ['required_without:machineId', 'string', 'max:191'],
            'basic.uptimeSeconds' => ['nullable', 'integer'],
            'basic.locale' => ['nullable', 'string', 'max:191'],
            'basic.timeZone' => ['nullable', 'string', 'max:191'],
            'basic.ipAddresses' => ['nullable', 'array'],
            'basic.ipAddresses.*' => ['nullable', 'string'],
            'basic.macAddresses' => ['nullable', 'array'],
            'basic.macAddresses.*' => ['nullable', 'string'],
            'network' => ['nullable', 'array'],
            'devices' => ['nullable', 'array'],
            'devices.total' => ['nullable', 'integer'],
            'devices.devices' => ['nullable', 'array'],
            'androidEmulators' => ['nullable', 'array'],
            'androidEmulators.total' => ['nullable', 'integer', 'min:0'],
            'androidEmulators.devices' => ['nullable', 'array'],
            'whatsappGateway' => ['nullable', 'array'],
            'whatsappGateway.total' => ['nullable', 'integer'],
            'whatsappGateway.devices' => ['nullable', 'array'],
            'whatsappGateway.devices.*.id' => ['nullable', 'string', 'max:191'],
            'whatsappGateway.devices.*.name' => ['nullable', 'string', 'max:191'],
            'whatsappGateway.devices.*.status' => ['nullable', 'string', 'max:191'],
            'whatsappGateway.devices.*.connected' => ['nullable', 'boolean'],
            'whatsappGateway.devices.*.phone' => ['nullable', 'string', 'max:30'],
            'whatsappGateway.devices.*.auto_reply_enabled' => ['nullable', 'boolean'],
            'whatsappGateway.devices.*.created_at' => ['nullable', 'date'],
            'whatsappGateway.devices.*.updated_at' => ['nullable', 'date'],
            'remox_payload' => ['nullable', 'array'],
            'remox_payload.total' => ['nullable', 'integer'],
            'remoteClientId' => ['nullable', 'string', 'max:191'],
            'account' => ['nullable', 'array'],
            'account.user' => ['nullable', 'array'],
            'account.user.id' => ['nullable', 'integer'],
            'account.user.name' => ['nullable', 'string', 'max:255'],
            'account.user.email' => ['nullable', 'email', 'max:255'],
            'account.user.phone' => ['nullable', 'string', 'max:30'],
            'account.user.phonecode' => ['nullable', 'string', 'max:10'],
            'account.user.role' => ['nullable', 'string', 'max:50'],
        ]);

        $basic = $validated['basic'] ?? [];

        $machineId = $basic['machineId'] ?? $validated['machineId'] ?? null;

        if (! $machineId) {
            return response()->json([
                'message' => 'Machine ID is required to store the device report.',
            ], 422);
        }

        $devicePayload = [
            'reported_at' => Carbon::parse($validated['timestamp']),
            'app_version' => $validated['appVersion'],
            'user_agent' => $validated['userAgent'],
            'platform' => $basic['platform'] ?? null,
            'release' => $basic['release'] ?? null,
            'hostname' => $basic['hostname'] ?? null,
            'username' => $basic['username'] ?? null,
            'arch' => $basic['arch'] ?? null,
            'cpu' => $basic['cpus'] ?? null,
            'cpu_cores' => $basic['cpuCores'] ?? null,
            'total_mem' => $basic['totalMem'] ?? null,
            'free_mem' => $basic['freeMem'] ?? null,
            'uptime_seconds' => $basic['uptimeSeconds'] ?? null,
            'machine_id' => $machineId,
            'locale' => $basic['locale'] ?? null,
            'time_zone' => $basic['timeZone'] ?? null,
            'ip_addresses' => $basic['ipAddresses'] ?? [],
            'mac_addresses' => $basic['macAddresses'] ?? [],
            'devices_total' => $validated['devices']['total'] ?? $validated['count'] ?? null,
            'android_emulators_total' => $validated['androidEmulators']['total'] ?? null,
            'basic_payload' => $basic,
            'network_payload' => $validated['network'] ?? null,
            'devices_payload' => $validated['devices'] ?? null,
            'android_emulators_payload' => $validated['androidEmulators'] ?? null,
            'whatsapp_gateway_payload' => $validated['whatsappGateway'] ?? null,
            'adb_remote_payload' => $this->buildAdbPayload($validated, $request),
            'remox_payload' => $validated['remox_payload'] ?? null,
            'remote_client_id' => $validated['remoteClientId'] ?? null,
        ];

        if (array_key_exists('latitude', $validated) && array_key_exists('longitude', $validated)
            && ! is_null($validated['latitude']) && ! is_null($validated['longitude'])
        ) {
            $existingDevice = Device::where('machine_id', $machineId)->first();
            $locationChanged = ! $existingDevice
                || (float) $existingDevice->latitude !== (float) $validated['latitude']
                || (float) $existingDevice->longitude !== (float) $validated['longitude'];

            $devicePayload['latitude'] = $validated['latitude'];
            $devicePayload['longitude'] = $validated['longitude'];
            $devicePayload['location_accuracy_m'] = $validated['locationAccuracyM'] ?? null;
            $devicePayload['location_visible'] = $validated['locationVisible'] ?? true;

            if ($locationChanged) {
                $devicePayload['location_updated_at'] = now();
            }
        }

        if ($machineId) {
            $device = Device::updateOrCreate(
                ['machine_id' => $machineId],
                $devicePayload,
            );
        } else {
            $device = Device::create($devicePayload);
        }

        $this->syncAccountToDevice($device, $validated['account'] ?? null);

        $status = $device->wasRecentlyCreated ? 201 : 200;

        return response()->json([
            'message' => $device->wasRecentlyCreated ? 'Report stored' : 'Report updated',
            'device_id' => $device->id,
            'user_id' => $device->user_id,
        ], $status);
    }

    private function syncAccountToDevice(Device $device, ?array $account): void
    {
        if ($device->user_id || empty($account['user']) || ! is_array($account['user'])) {
            return;
        }

        $accountUser = $account['user'];

        $user = null;

        if (! empty($accountUser['id'])) {
            $user = User::find($accountUser['id']);
        }

        if (! $user && ! empty($accountUser['email'])) {
            $user = User::where('email', $accountUser['email'])->first();
        }

        if (! $user && ! empty($accountUser['email'])) {
            $user = User::create([
                'name' => $accountUser['name'] ?? $accountUser['email'],
                'email' => $accountUser['email'],
                'phone_code' => $accountUser['phonecode'] ?? $accountUser['phone_code'] ?? null,
                'phone' => $accountUser['phone'] ?? null,
                'password' => Hash::make(Str::random(32)),
                'role' => $accountUser['role'] ?? 'user',
                ...$this->defaultPackageAssignment($accountUser['package_id'] ?? null),
            ]);
        } elseif ($user) {
            $user->fill(array_filter([
                'name' => $accountUser['name'] ?? null,
                'phone_code' => $accountUser['phonecode'] ?? $accountUser['phone_code'] ?? null,
                'phone' => $accountUser['phone'] ?? null,
                'role' => $accountUser['role'] ?? null,
            ], fn ($value) => ! is_null($value)));

            if (($accountUser['package_id'] ?? null) && $accountUser['package_id'] !== $user->package_id) {
                $user->fill($this->defaultPackageAssignment($accountUser['package_id']));
            } elseif (! $user->package_id) {
                $user->fill($this->defaultPackageAssignment());
            }

            if ($user->isDirty()) {
                $user->save();
            }
        }

        if ($user) {
            $device->forceFill(['user_id' => $user->id])->save();
        }
    }

    private function buildAdbPayload(array $validated, Request $request): ?array
    {
        $payload = [
            'event' => $validated['event'] ?? null,
            'action' => $validated['action'] ?? null,
            'count' => $validated['count'] ?? null,
            'uid' => $validated['uid'] ?? null,
            'machineId' => $validated['machineId'] ?? ($validated['basic']['machineId'] ?? null),
            'devices' => $request->input('devices'),
            'device' => $validated['device'] ?? $request->input('device'),
        ];

        $payload = array_filter(
            $payload,
            fn ($value) => ! is_null($value) && $value !== []
        );

        return $payload ?: null;
    }

    private function defaultPackageAssignment(?int $preferredPackageId = null): array
    {
        $package = $preferredPackageId
            ? Package::find($preferredPackageId)
            : Package::query()
                ->where('is_active', true)
                ->orderBy('price')
                ->first();

        if (! $package) {
            return ['package_id' => null, 'package_expires_at' => null];
        }

        $interval = max(1, $package->billing_interval ?? 1);
        $expiresAt = $package->price > 0
            ? now()->addMonths($interval)
            : now()->addYears(1);

        return [
            'package_id' => $package->id,
            'package_expires_at' => $expiresAt,
        ];
    }
}
