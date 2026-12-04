<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RemoxConnection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class RemoxTerminalController extends Controller
{
    /**
     * POST /api/remox/terminal/issue
     *
     * Dipanggil dari browser (via AJAX, bukan Socket.io).
     * Butuh session auth (cookie) — hanya dari web.
     * Kembalikan short-lived token (15 menit) untuk dipakai koneksi Socket.io.
     */
    public function issue(Request $request): JsonResponse
    {
        $request->validate([
            'connection_uuid'  => 'required|string|size:36',
            'via'              => 'nullable|in:public,local',
            'target_client_id' => 'nullable|string|max:191',
        ]);

        $user = $request->user(); // dari session / jwt middleware
        $uuid = $request->input('connection_uuid');
        $via  = $request->input('via', 'public');

        $conn = RemoxConnection::where('user_id', $user->id)
            ->where('uuid', $uuid)
            ->first();

        if (! $conn) {
            return response()->json(['error' => 'Koneksi tidak ditemukan'], 404);
        }

        // RDP tidak bisa via web terminal
        if ($conn->type === 'rdp') {
            return response()->json(['error' => 'RDP tidak didukung via web terminal'], 422);
        }

        // Buat token sekali pakai dengan TTL 15 menit
        $token = Str::uuid()->toString();

        Cache::put("remox_terminal:{$token}", [
            'user_id'          => $user->id,
            'conn_uuid'        => $conn->uuid,
            'via'              => $via,
            'target_client_id' => $via === 'local' ? $request->input('target_client_id') : null,
            'type'             => $conn->type,
            'host'             => $conn->host,
            'port'             => $conn->port,
            'username'         => $conn->username,
            'password'         => $conn->password ? decrypt($conn->password) : null,
            'privateKey'       => $conn->private_key ? decrypt($conn->private_key) : null,
        ], now()->addMinutes(15));

        return response()->json([
            'terminal_token' => $token,
            'expires_in'     => 900, // detik
        ]);
    }

    /**
     * POST /api/remox/terminal/redeem
     *
     * Dipanggil HANYA oleh remote-server (server-to-server).
     * Menukar token dengan detail koneksi SSH/Telnet.
     * Token dihapus setelah digunakan (sekali pakai).
     */
    public function redeem(Request $request): JsonResponse
    {
        $request->validate(['token' => 'required|string']);

        $token = $request->input('token');
        $key   = "remox_terminal:{$token}";
        $data  = Cache::get($key);

        if (! $data) {
            return response()->json(['error' => 'Token tidak valid atau sudah kedaluwarsa'], 401);
        }

        // Hapus agar tidak bisa dipakai lagi (sekali pakai)
        Cache::forget($key);

        return response()->json([
            'via'              => $data['via'] ?? 'public',
            'target_client_id' => $data['target_client_id'] ?? null,
            'conn' => [
                'type'       => $data['type'],
                'host'       => $data['host'],
                'port'       => $data['port'],
                'username'   => $data['username'],
                'password'   => $data['password'],
                'privateKey' => $data['privateKey'],
            ],
        ]);
    }
}
