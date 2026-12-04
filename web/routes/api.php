<?php

use App\Http\Controllers\Api\AppReleaseHistoryController;
use App\Http\Controllers\Api\AppVersionController;
use App\Http\Controllers\Api\CommunityMapController;
use App\Http\Controllers\Api\CommunityStatsController;
use App\Http\Controllers\Api\DeviceReportController;
use App\Http\Controllers\Api\JwtAuthController;
use App\Http\Controllers\Api\PackageController;
use App\Http\Controllers\Api\RemoxConnectionController;
use App\Http\Controllers\Api\RemoxTerminalController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\StarDeskController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('register', [JwtAuthController::class, 'register']);
    Route::post('login', [JwtAuthController::class, 'login']);
    Route::post('refresh', [JwtAuthController::class, 'refresh']);
    Route::middleware('jwt.auth')->get('me', [JwtAuthController::class, 'me']);
});

Route::middleware('api')->post('/report/user-agent', DeviceReportController::class);

Route::get('community/map-points', [CommunityMapController::class, 'index']);
Route::get('community/stats', CommunityStatsController::class);

Route::get('services', [ServiceController::class, 'index']);
Route::get('packages', [PackageController::class, 'index']);
Route::get('version', AppVersionController::class);
Route::get('releases', AppReleaseHistoryController::class);
Route::middleware('jwt.auth')->get('package', [PackageController::class, 'show']);

// Remox cloud sync (requires jwt auth from Electron app)
Route::middleware('jwt.auth')->prefix('remox')->group(function () {
    Route::get('connections', [RemoxConnectionController::class, 'index']);
    Route::post('connections/sync', [RemoxConnectionController::class, 'sync']);
    Route::delete('connections/{uuid}', [RemoxConnectionController::class, 'destroy']);
});

// Redeem terminal token — dipanggil server-to-server oleh remote-server (no user auth, protected by token itself)
Route::post('remox/terminal/redeem', [RemoxTerminalController::class, 'redeem']);

// MikroTik device sync dari Electron StarBox (jwt.auth — Bearer token dari Electron)
use App\Http\Controllers\MikrotikController;

Route::middleware('jwt.auth')->prefix('mikrotik')->group(function () {
    Route::post('devices/sync', [MikrotikController::class, 'apiSync']);
    Route::get('devices', [MikrotikController::class, 'apiIndex']);
});

// Proxy agent status — dipanggil browser (no auth, hanya proxy ke relay server)
Route::get('mikrotik/agents', function () {
    $relayUrl = rtrim(config('app.remote_server_url', 'https://starbox.weagate.com:4200'), '/');
    try {
        $res = \Illuminate\Support\Facades\Http::timeout(4)->get("{$relayUrl}/api/mikrotik/agents");

        return response()->json($res->json(), $res->status());
    } catch (\Throwable) {
        return response()->json(['agents' => []]);
    }
});

// Validate StarDesk web token — dipanggil server-to-server oleh remote-server
Route::post('stardesk/validate-web-token', [StarDeskController::class, 'validateToken']);
