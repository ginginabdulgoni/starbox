<?php

namespace App\Http\Controllers;

use App\Models\AppRelease;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AppReleaseController extends Controller
{
    public function index()
    {
        $releases = AppRelease::query()->latest()->paginate(10);

        return view('app_releases.index', compact('releases'));
    }

    public function create()
    {
        return view('app_releases.create');
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        $release = AppRelease::create($data);

        $this->handleUploads($request, $release);

        return redirect()->route('app-releases.index')
            ->with('status', 'Release created.');
    }

    public function edit(AppRelease $app_release)
    {
        return view('app_releases.edit', ['release' => $app_release]);
    }

    public function update(Request $request, AppRelease $app_release)
    {
        $app_release->update($this->validateData($request));

        $this->handleUploads($request, $app_release, true);

        return redirect()->route('app-releases.index')
            ->with('status', 'Release updated.');
    }

    public function destroy(AppRelease $app_release)
    {
        $this->deleteFiles($app_release);
        $app_release->delete();

        return redirect()->route('app-releases.index')
            ->with('status', 'Release deleted.');
    }

    private function validateData(Request $request): array
    {
        $data = $request->validate([
            'version' => ['required', 'string', 'max:50'],
            'channel' => ['required', 'string', 'max:50'],
            'changelog' => ['nullable', 'string'],
            'metadata' => ['nullable', 'string'],
            'mac' => ['nullable', 'file'],
            'linux' => ['nullable', 'file'],
            'windows' => ['nullable', 'file'],
        ]);

        $data['metadata'] = $this->parseMetadata($data['metadata'] ?? null);

        unset($data['mac'], $data['linux'], $data['windows']);

        return $data;
    }

    private function handleUploads(Request $request, AppRelease $release, bool $updating = false): void
    {
        $disk = Storage::disk('public');

        foreach ([
            'mac' => 'mac_path',
            'linux' => 'linux_path',
            'windows' => 'windows_path',
        ] as $input => $column) {
            if (! $request->hasFile($input)) {
                continue;
            }

            if ($updating && $release->$column) {
                $this->deleteStoredFile($release->$column);
            }

            $file = $request->file($input);
            $originalName = $file->getClientOriginalName();
            $path = $file->storeAs('app_releases', $originalName, 'public');
            $release->$column = $path;

            $checksumColumn = str_replace('_path', '_checksum', $column);
            $release->$checksumColumn = hash_file('sha256', $disk->path($path));
        }

        $release->save();
    }

    private function deleteFiles(AppRelease $release): void
    {
        foreach (['mac_path', 'linux_path', 'windows_path'] as $column) {
            $this->deleteStoredFile($release->$column);
        }
    }

    private function deleteStoredFile(?string $path): void
    {
        if (! $path) {
            return;
        }

        $path = ltrim($path, '/');

        if (\Illuminate\Support\Str::startsWith($path, 'storage/')) {
            $path = Str::after($path, 'storage/');
        }

        Storage::disk('public')->delete($path);
    }

    private function parseMetadata(?string $metadata): ?array
    {
        if (! $metadata) {
            return null;
        }

        $decoded = json_decode($metadata, true);

        return is_array($decoded) ? $decoded : null;
    }
}
