<?php

namespace App\Http\Controllers;

use App\Models\MikrotikDevice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MikrotikController extends Controller
{
    protected string $relayUrl;

    public function __construct()
    {
        $this->relayUrl = rtrim(
            config('app.remote_server_url', 'https://starbox.weagate.com:4200'),
            '/'
        );
    }

    // ── Web: halaman utama MikroTik Manager ───────────────────────────────
    public function index(Request $request): View
    {
        $devices = MikrotikDevice::where('user_id', $request->user()->id)
            ->latest('last_synced_at')
            ->get();

        // Ambil agent yang sedang online dari relay server
        $onlineClientIds = $this->getOnlineClientIds();

        // Ambil daftar StarBox machine milik user (untuk pilih relay lokal)
        $starboxMachines = \App\Models\Device::where('user_id', $request->user()->id)
            ->whereNotNull('remote_client_id')
            ->select('id', 'hostname', 'remote_client_id', 'reported_at')
            ->orderByDesc('reported_at')
            ->get();

        return view('mikrotik.index', compact('devices', 'onlineClientIds', 'starboxMachines'));
    }

    // ── Web: hapus device ─────────────────────────────────────────────────
    public function destroy(Request $request, MikrotikDevice $mikrotikDevice): JsonResponse
    {
        abort_if($mikrotikDevice->user_id !== $request->user()->id, 403);
        $mikrotikDevice->delete();

        return response()->json(['success' => true]);
    }

    // ── Web: issue terminal token (dipanggil browser via AJAX) ────────────
    public function terminalIssue(Request $request): JsonResponse
    {
        $request->validate(['device_id' => 'required|integer']);

        $device = MikrotikDevice::where('id', $request->device_id)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();

        $token = Str::uuid()->toString();

        // Simpan di cache dengan format yg sama seperti Remox terminal
        // sehingga relay server bisa redeem via endpoint yg sama
        Cache::put("remox_terminal:{$token}", [
            'user_id'          => $request->user()->id,
            'via'              => 'local',
            'target_client_id' => $device->client_id,
            'type'             => 'ssh',
            'host'             => $device->host,
            'port'             => $device->ssh_port,
            'username'         => $device->username,
            'password'         => $device->password,
            'privateKey'       => null,
        ], now()->addMinutes(15));

        return response()->json([
            'terminal_token'   => $token,
            'target_client_id' => $device->client_id,
            'relay_url'        => $this->relayUrl,
            'expires_in'       => 900,
        ]);
    }

    // ── API: sync devices dari Electron StarBox (jwt.auth required) ──────
    public function apiSync(Request $request): JsonResponse
    {
        $request->validate([
            'client_id' => 'required|string|max:128',
            'devices'   => 'required|array',
        ]);

        $userId   = $request->user()->id;
        $clientId = $request->input('client_id');

        $synced = 0;
        foreach ($request->input('devices') as $d) {
            if (empty($d['host'])) continue;

            MikrotikDevice::updateOrCreate(
                ['client_id' => $clientId, 'device_id' => $d['id'] ?? $d['host']],
                [
                    'user_id'        => $userId,
                    'name'           => $d['name']        ?? $d['host'],
                    'host'           => $d['host'],
                    'ssh_port'       => (int) ($d['sshPort']    ?? 22),
                    'web_port'       => (int) ($d['webPort']    ?? 80),
                    'winbox_port'    => (int) ($d['winboxPort'] ?? 8291),
                    'username'       => $d['username']    ?? 'admin',
                    'password'       => isset($d['password']) && $d['password'] !== '' ? $d['password'] : null,
                    'note'           => $d['note']         ?? null,
                    'hostname'       => $d['_hostname']    ?? null,
                    'platform'       => $d['_platform']    ?? null,
                    'last_synced_at' => now(),
                ]
            );
            $synced++;
        }

        return response()->json(['success' => true, 'synced' => $synced]);
    }

    // ── API: daftar devices (dipanggil relay server / dashboard) ─────────
    public function apiIndex(Request $request): JsonResponse
    {
        $userId = $request->user()?->id;

        $query = MikrotikDevice::latest('last_synced_at');
        if ($userId) {
            $query->where('user_id', $userId);
        }

        $devices         = $query->get();
        $onlineClientIds = $this->getOnlineClientIds();

        return response()->json([
            'devices' => $devices->map(fn ($d) => array_merge($d->toArray(), [
                'agent_online' => in_array($d->client_id, $onlineClientIds),
            ])),
        ]);
    }

    // ── Helper ─────────────────────────────────────────────────────────────
    private function getOnlineClientIds(): array
    {
        try {
            $res = Http::timeout(4)->get("{$this->relayUrl}/api/mikrotik/agents");
            if ($res->ok()) {
                return collect($res->json('agents', []))->pluck('clientId')->all();
            }
        } catch (\Throwable) {}
        return [];
    }
}
