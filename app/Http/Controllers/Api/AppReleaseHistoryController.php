<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Riwayat rilis untuk halaman Changelog di aplikasi StarBox
 * (GET /api/releases?channel=stable&limit=20), terbaru lebih dulu.
 */
class AppReleaseHistoryController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $channel = $request->string('channel')->trim()->value();
        $limit = max(1, min(50, (int) $request->integer('limit', 20)));

        $releases = AppRelease::query()
            ->when($channel !== '', fn ($query) => $query->where('channel', $channel))
            ->latest()
            ->latest('id')
            ->limit($limit)
            ->get();

        return response()->json([
            'data' => $releases
                ->map(fn (AppRelease $release) => AppVersionController::releasePayload($release))
                ->values(),
        ]);
    }
}
