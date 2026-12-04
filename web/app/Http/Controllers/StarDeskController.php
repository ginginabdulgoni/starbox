<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class StarDeskController extends Controller
{
    /**
     * GET /devices/{device}/remote
     * Halaman viewer StarDesk dari browser.
     */
    public function remote(Request $request, Device $device): View
    {
        $user = $request->user();

        if ($user->role !== 'admin' && $device->user_id !== $user->id) {
            abort(403, 'Akses dilarang.');
        }

        return view('devices.remote', compact('device'));
    }

    /**
     * POST /stardesk/issue-token
     * Dipanggil dari browser (AJAX, session auth).
     * Kembalikan short-lived token (15 menit) untuk koneksi Socket.io ke remote-server.
     */
    public function issueToken(Request $request): JsonResponse
    {
        $request->validate(['machine_id' => 'required|string|max:255']);

        $user = $request->user();

        $device = Device::where('machine_id', $request->machine_id)
            ->when($user->role !== 'admin', fn ($q) => $q->where('user_id', $user->id))
            ->first();

        if (! $device) {
            return response()->json(['error' => 'Device tidak ditemukan'], 404);
        }

        // Rekonstruksi remote-server client_id yang dibuat oleh Electron app:
        // `sb-${hostname.slice(0,16)}-${machineId_alphanum.slice(0,24)}`
        $remoteClientId = $this->buildRemoteClientId($device->machine_id, $device->hostname);

        $token = Str::uuid()->toString();

        // Token TIDAK dihapus setelah digunakan — browser boleh reconnect dalam window 15 menit
        Cache::put("stardesk_web:{$token}", [
            'user_id'          => $user->id,
            'machine_id'       => $device->machine_id,
            'remote_client_id' => $remoteClientId,
            'hostname'         => $device->hostname,
        ], now()->addMinutes(15));

        return response()->json([
            'web_token'        => $token,
            'remote_client_id' => $remoteClientId,
            'expires_in'       => 900,
        ]);
    }

    /**
     * Rekonstruksi client_id yang dipakai Electron app di remote-server.
     * Harus identik dengan _stableRemoteClientId di electron-main.js:
     *   `sb-${hostname16}-${machineId24}`
     */
    private function buildRemoteClientId(string $machineId, ?string $hostname): string
    {
        $mid  = preg_replace('/[^a-zA-Z0-9]/', '', $machineId);
        $mid  = substr($mid, 0, 24);
        $host = preg_replace('/[^a-zA-Z0-9-]/', '', $hostname ?? '');
        $host = substr($host, 0, 16);
        return "sb-{$host}-{$mid}";
    }

    /**
     * POST /api/stardesk/validate-web-token
     * Dipanggil HANYA oleh remote-server (server-to-server).
     * Validasi token dan kembalikan user_id tanpa menghapus token.
     */
    public function validateToken(Request $request): JsonResponse
    {
        $request->validate(['token' => 'required|string']);

        $data = Cache::get("stardesk_web:{$request->token}");

        if (! $data) {
            return response()->json(['error' => 'Token tidak valid atau sudah kedaluwarsa'], 401);
        }

        return response()->json([
            'user_id'          => $data['user_id'],
            'machine_id'       => $data['machine_id'],
            'remote_client_id' => $data['remote_client_id'],
            'hostname'         => $data['hostname'],
        ]);
    }
}
