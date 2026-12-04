<?php

namespace App\Http\Controllers;

use App\Models\AppRelease;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AppReleaseDownloadController extends Controller
{
    public function __invoke(Request $request, AppRelease $release, string $platform): StreamedResponse
    {
        $column = "{$platform}_path";

        if (! in_array($column, ['mac_path', 'linux_path', 'windows_path'], true)) {
            abort(404);
        }

        $path = $release->$column;

        if (! $path) {
            abort(404);
        }

        $trimmed = ltrim($path, '/');

        if (Str::startsWith($trimmed, ['http://', 'https://'])) {
            return redirect()->away($path);
        }

        if (Str::startsWith($trimmed, 'storage/')) {
            $filesystemPath = Str::after($trimmed, 'storage/');
        } else {
            $filesystemPath = $trimmed;
        }

        $publicDisk = Storage::disk('public');

        if ($publicDisk->exists($filesystemPath)) {
            return $publicDisk->download($filesystemPath);
        }

        if (Storage::exists($filesystemPath)) {
            return Storage::download($filesystemPath);
        }

        abort(404);
    }
}
