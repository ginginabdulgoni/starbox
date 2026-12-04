<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DeviceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user?->role === 'admin';
        $search = $request->input('search');
        $versionFilter = trim((string) $request->input('version', ''));
        $versionFilter = $versionFilter !== '' ? $versionFilter : null;
        $perPage = (int) $request->input('perPage', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100], true) ? $perPage : 20;

        $sortColumn = $request->input('sort', 'reported_at');
        $sortDir    = $request->input('dir', 'desc') === 'asc' ? 'asc' : 'desc';
        $allowedSorts = ['machine_id', 'hostname', 'platform', 'app_version', 'reported_at', 'updated_at', 'created_at'];
        if (! in_array($sortColumn, $allowedSorts, true)) {
            $sortColumn = 'reported_at';
        }

        $baseDevices = Device::query()
            ->when(! $isAdmin, fn ($query) => $query->where('user_id', $user->id));

        $filteredDevices = (clone $baseDevices)
            ->when($search, function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('machine_id', 'like', "%{$search}%")
                        ->orWhere('hostname', 'like', "%{$search}%")
                        ->orWhere('platform', 'like', "%{$search}%")
                        ->orWhere('basic_payload->username', 'like', "%{$search}%");
                });
            })
            ->when($versionFilter, function ($query) use ($versionFilter) {
                if ($versionFilter === 'Unknown') {
                    $query->where(function ($sub) {
                        $sub->whereNull('app_version')
                            ->orWhere('app_version', '');
                    });
                    return;
                }
                $query->where('app_version', $versionFilter);
            });

        $statsTimezone = get_setting('timezone', config('app.timezone'));
        $statsNow = now($statsTimezone);
        $recentWindow = $statsNow->copy()->subHour();
        $recentWindowForQuery = $recentWindow->copy()->setTimezone('UTC');

        $devices = (clone $filteredDevices)
            ->with('user.package')
            ->orderBy($sortColumn, $sortDir)
            ->paginate($perPage)
            ->withQueryString();

        $recentStatsBase = (clone $baseDevices)
            ->where(function ($query) use ($recentWindowForQuery) {
                $query->where('reported_at', '>=', $recentWindowForQuery)
                    ->orWhere('updated_at', '>=', $recentWindowForQuery);
            });

        $platformGroups = (clone $recentStatsBase)
            ->selectRaw("LOWER(COALESCE(platform, 'unknown')) as platform_norm, COUNT(*) as total")
            ->groupBy('platform_norm')
            ->orderByDesc('total')
            ->get();

        $recentTotal = (clone $recentStatsBase)->count();
        $platformBreakdown = $platformGroups->mapWithKeys(fn ($item) => [$item->platform_norm => $item->total])->toArray();
        $platformTotals = [
            'linux' => $this->sumPlatformGroup($platformBreakdown, ['linux']),
            'windows' => $this->sumPlatformGroup($platformBreakdown, ['win', 'windows']),
            'darwin' => $this->sumPlatformGroup($platformBreakdown, ['darwin', 'mac', 'osx']),
        ];
        $recognizedSum = array_sum($platformTotals);
        $platformKnownTotal = $recognizedSum;
        $recentOthers = max($recentTotal - $recognizedSum, 0);

        $recentSummary = $this->summarizePayloadTotals($recentStatsBase);
        $devicePayloadTotal = $recentSummary['device_total'];
        $devicePayloadActive = $recentSummary['device_active'];
        $devicePayloadStopped = $recentSummary['device_stopped'];
        $whatsappPayloadTotal = $recentSummary['whatsapp_total'];
        $whatsappPayloadConnected = $recentSummary['whatsapp_connected'];
        $whatsappPayloadDisconnected = $recentSummary['whatsapp_disconnected'];
        $adbRemoteReports = $recentSummary['adb_remote_reports'];
        $adbRemoteDevices = $recentSummary['adb_remote_devices'];
        $adbRemoteConnected = $recentSummary['adb_remote_connected'];
        $adbRemoteDisconnected = $recentSummary['adb_remote_disconnected'];

        if ($request->wantsJson()) {
            return response()->json($devices);
        }

        $recentAnonymous = (clone $recentStatsBase)->whereNull('user_id')->count();
        $recentKnown = $recentTotal - $recentAnonymous;
        $averageDevicesPerReport = $recentTotal ? round($devicePayloadTotal / $recentTotal, 1) : 0;
        $devicePayloadActivePercent = $devicePayloadTotal ? round(($devicePayloadActive / $devicePayloadTotal) * 100, 1) : 0;
        $whatsappConnectedPercent = $whatsappPayloadTotal ? round(($whatsappPayloadConnected / $whatsappPayloadTotal) * 100, 1) : 0;

        $monthStartDisplay = $statsNow->copy()->startOfMonth();
        $yearStartDisplay = $statsNow->copy()->startOfYear();

        $monthlyWindowStart = $monthStartDisplay->copy()->setTimezone('UTC');
        $yearlyWindowStart = $yearStartDisplay->copy()->setTimezone('UTC');

        $monthlyStatsBase = (clone $baseDevices)
            ->where(function ($query) use ($monthlyWindowStart) {
                $query->where('reported_at', '>=', $monthlyWindowStart)
                    ->orWhere('updated_at', '>=', $monthlyWindowStart);
            });
        $yearlyStatsBase = (clone $baseDevices)
            ->where(function ($query) use ($yearlyWindowStart) {
                $query->where('reported_at', '>=', $yearlyWindowStart)
                    ->orWhere('updated_at', '>=', $yearlyWindowStart);
            });

        $monthlyReports = (clone $monthlyStatsBase)->count();
        $yearlyReports = (clone $yearlyStatsBase)->count();

        $monthlySummary = $this->summarizePayloadTotals($monthlyStatsBase);
        $yearlySummary = $this->summarizePayloadTotals($yearlyStatsBase);

        $monthlyDeviceActivePercent = $monthlySummary['device_total']
            ? round(($monthlySummary['device_active'] / $monthlySummary['device_total']) * 100, 1)
            : 0;
        $yearlyDeviceActivePercent = $yearlySummary['device_total']
            ? round(($yearlySummary['device_active'] / $yearlySummary['device_total']) * 100, 1)
            : 0;
        $monthlyWhatsAppConnectedPercent = $monthlySummary['whatsapp_total']
            ? round(($monthlySummary['whatsapp_connected'] / $monthlySummary['whatsapp_total']) * 100, 1)
            : 0;
        $yearlyWhatsAppConnectedPercent = $yearlySummary['whatsapp_total']
            ? round(($yearlySummary['whatsapp_connected'] / $yearlySummary['whatsapp_total']) * 100, 1)
            : 0;

        $allTimeReports = (clone $baseDevices)->count();

        // Totals per app_version
        $versionTotals = (clone $baseDevices)
            ->selectRaw("COALESCE(app_version, 'Unknown') as version, COUNT(*) as total")
            ->groupBy('version')
            ->orderByDesc('total')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->version => $row->total])
            ->toArray();

        return view('devices.index', compact(
            'devices',
            'platformTotals',
            'platformBreakdown',
            'recentTotal',
            'recentOthers',
            'recentWindow',
            'statsNow',
            'statsTimezone',
            'devicePayloadTotal',
            'devicePayloadActive',
            'devicePayloadStopped',
            'whatsappPayloadTotal',
            'whatsappPayloadConnected',
            'whatsappPayloadDisconnected',
            'adbRemoteReports',
            'adbRemoteDevices',
            'adbRemoteConnected',
            'adbRemoteDisconnected',
            'recentAnonymous',
            'recentKnown',
            'averageDevicesPerReport',
            'devicePayloadActivePercent',
            'whatsappConnectedPercent',
            'search',
            'versionFilter',
            'perPage',
            'monthlyReports',
            'yearlyReports',
            'monthStartDisplay',
            'yearStartDisplay',
            'monthlySummary',
            'yearlySummary',
            'monthlyDeviceActivePercent',
            'yearlyDeviceActivePercent',
            'monthlyWhatsAppConnectedPercent',
            'yearlyWhatsAppConnectedPercent',
            'allTimeReports',
            'isAdmin',
            'platformKnownTotal',
            'versionTotals',
            'sortColumn',
            'sortDir'
        ));
    }

    public function destroyBulk(Request $request)
    {
        $request->validate(['ids' => 'required|array', 'ids.*' => 'integer']);
        $user = $request->user();

        $query = Device::whereIn('id', $request->ids);
        if ($user->role !== 'admin') {
            $query->where('user_id', $user->id);
        }
        $count = $query->count();
        $query->delete();

        return redirect()->route('devices.index')
            ->with('success', "{$count} device berhasil dihapus.");
    }

    public function destroy(Request $request, Device $device)
    {
        $user = $request->user();

        if ($user->role !== 'admin' && $device->user_id !== $user->id) {
            abort(403, 'Akses dilarang.');
        }

        $device->delete();

        return redirect()->route('devices.index')
            ->with('success', 'Device berhasil dihapus.');
    }

    private function sumPlatformGroup(array $breakdown, array $needles): int
    {
        return collect($breakdown)
            ->filter(fn ($count, $platform) => Str::of($platform)->contains($needles))
            ->sum();
    }

    public function show(Request $request, Device $device)
    {
        $user = $request->user();

        if ($user?->role !== 'admin' && $device->user_id !== $user?->id) {
            abort(403, 'Akses dilarang.');
        }

        $device->load('user.package');

        if ($request->wantsJson()) {
            return response()->json($device);
        }

        return view('devices.show', compact('device'));
    }

    private function summarizePayloadTotals($builder): array
    {
        $payloads = (clone $builder)
            ->select('devices_payload', 'android_emulators_payload', 'whatsapp_gateway_payload', 'adb_remote_payload')
            ->get();

        $deviceTotal = 0;
        $deviceActive = 0;
        $deviceStopped = 0;
        $androidEmulatorTotal = 0;
        $androidEmulatorActive = 0;
        $androidEmulatorStopped = 0;
        $whatsappTotal = 0;
        $whatsappConnected = 0;
        $whatsappDisconnected = 0;
        $adbRemoteReports = 0;
        $adbRemoteDevices = 0;
        $adbRemoteConnected = 0;
        $adbRemoteDisconnected = 0;

        foreach ($payloads as $payloadRow) {
            $webDevices = collect($payloadRow->devices_payload['devices'] ?? []);
            $deviceTotal += $webDevices->count();
            $deviceActive += $webDevices->filter(fn ($entry) => str_contains(strtolower($entry['status'] ?? ''), 'active'))->count();
            $deviceStopped += $webDevices->filter(fn ($entry) => str_contains(strtolower($entry['status'] ?? ''), 'stop'))->count();

            $androidEmulators = collect($payloadRow->android_emulators_payload['devices'] ?? []);
            $androidEmulatorTotal += $androidEmulators->count();
            $androidEmulatorActive += $androidEmulators->filter(fn ($entry) => str_contains(strtolower($entry['status'] ?? ''), 'active'))->count();
            $androidEmulatorStopped += $androidEmulators->filter(fn ($entry) => str_contains(strtolower($entry['status'] ?? ''), 'stop'))->count();

            $whatsappDevices = collect($payloadRow->whatsapp_gateway_payload['devices'] ?? []);
            $whatsappTotal += $whatsappDevices->count();
            $connectedCount = $whatsappDevices->filter(fn ($entry) => (bool) ($entry['connected'] ?? false))->count();
            $whatsappConnected += $connectedCount;
            $whatsappDisconnected += $whatsappDevices->count() - $connectedCount;

            $adbPayload = $payloadRow->adb_remote_payload ?? null;
            if ($adbPayload) {
                $adbRemoteReports++;

                $adbDevicesList = collect($adbPayload['devices'] ?? []);
                $adbRemoteDevices += $adbDevicesList->count();

                if (! empty($adbPayload['device'])) {
                    $adbRemoteDevices++;
                }

                $connectedCount = $adbDevicesList->filter(fn ($entry) => (bool) ($entry['connected'] ?? false))->count();
                $adbRemoteConnected += $connectedCount;
                $adbRemoteDisconnected += $adbDevicesList->count() - $connectedCount;

                if (! empty($adbPayload['device'])) {
                    $isConnected = (bool) ($adbPayload['device']['connected'] ?? false);
                    $adbRemoteConnected += $isConnected ? 1 : 0;
                    $adbRemoteDisconnected += $isConnected ? 0 : 1;
                }
            }
        }

        return [
            'device_total' => $deviceTotal,
            'device_active' => $deviceActive,
            'device_stopped' => $deviceStopped,
            'android_emulator_total' => $androidEmulatorTotal,
            'android_emulator_active' => $androidEmulatorActive,
            'android_emulator_stopped' => $androidEmulatorStopped,
            'whatsapp_total' => $whatsappTotal,
            'whatsapp_connected' => $whatsappConnected,
            'whatsapp_disconnected' => $whatsappDisconnected,
            'adb_remote_reports' => $adbRemoteReports,
            'adb_remote_devices' => $adbRemoteDevices,
            'adb_remote_connected' => $adbRemoteConnected,
            'adb_remote_disconnected' => $adbRemoteDisconnected,
        ];
    }
}
