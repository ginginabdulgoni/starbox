<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AppVersionController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $channel = $request->string('channel')->trim()->value();

        $releaseQuery = AppRelease::query();
        if ($channel !== '') {
            $releaseQuery->where('channel', $channel);
        }

        $release = $releaseQuery->latest()->first();

        if (! $release) {
            return response()->json([
                'data' => null,
                'message' => 'Release not found.',
            ], 404);
        }

        return response()->json([
            'data' => self::releasePayload($release),
        ]);
    }

    /** Payload satu rilis; dipakai juga oleh riwayat rilis (AppReleaseHistoryController). */
    public static function releasePayload(AppRelease $release): array
    {
        return [
            'version' => $release->version,
            'channel' => $release->channel,
            'changelog' => $release->changelog,
            'metadata' => $release->metadata,
            'downloads' => [
                'mac' => self::buildDownloadPayload($release->mac_path, $release->mac_checksum),
                'linux' => self::buildDownloadPayload($release->linux_path, $release->linux_checksum),
                'windows' => self::buildDownloadPayload($release->windows_path, $release->windows_checksum),
            ],
            'published_at' => $release->created_at,
            'updated_at' => $release->updated_at,
        ];
    }

    private static function buildDownloadPayload(?string $path, ?string $checksum): ?array
    {
        if (! $path) {
            return null;
        }

        $path = ltrim($path, '/');

        if (Str::startsWith($path, ['http://', 'https://'])) {
            $url = $path;
        } elseif (Str::startsWith($path, 'storage/')) {
            $url = asset($path);
        } else {
            $url = Storage::disk('public')->url($path);
        }

        return [
            'url' => $url,
            'checksum' => $checksum,
        ];
    }
}
