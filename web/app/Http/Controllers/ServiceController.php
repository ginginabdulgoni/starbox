<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $services = Service::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search')->trim();
                $query->where(function ($inner) use ($search) {
                    $inner
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('services.index', [
            'services' => $services,
            'search' => $request->search,
        ]);
    }

    public function create()
    {
        return view('services.create', [
            'service' => new Service(['is_active' => true, 'sort_order' => 0]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateService($request);

        if ($request->hasFile('icon_upload')) {
            $data['icon_path'] = $this->storeIcon($request->file('icon_upload'));
        } elseif (! empty($data['icon_path'])) {
            $data['icon_path'] = trim($data['icon_path']);
        }

        Service::create($data);

        return redirect()->route('services.index')->with('status', 'Service berhasil ditambahkan.');
    }

    public function edit(Service $service)
    {
        return view('services.edit', [
            'service' => $service,
        ]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $data = $this->validateService($request, $service);

        if ($request->hasFile('icon_upload')) {
            $data['icon_path'] = $this->storeIcon($request->file('icon_upload'), $service->icon_path);
        } elseif (array_key_exists('icon_path', $data)) {
            $data['icon_path'] = trim($data['icon_path']) ?: null;
        }

        $service->update($data);

        return redirect()->route('services.index')->with('status', 'Service berhasil diperbarui.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        $this->deleteStoredIcon($service->icon_path);
        $service->delete();

        return redirect()->route('services.index')->with('status', 'Service dihapus.');
    }

    protected function validateService(Request $request, ?Service $service = null): array
    {
        $service ??= new Service();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('services', 'slug')->ignore($service->id)],
            'category' => ['nullable', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:2048'],
            'icon_path' => ['nullable', 'string', 'max:255'],
            'icon_upload' => ['nullable', 'image', 'max:1024'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'meta' => ['nullable', 'string'],
        ]);

        $data['slug'] = Str::slug($data['slug'] ?: $data['name']);
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['is_active'] = $request->boolean('is_active');
        $data['icon_path'] = isset($data['icon_path']) ? trim($data['icon_path']) : null;
        $data['meta'] = $this->decodeMeta($data['meta'] ?? null);
        unset($data['icon_upload']);

        return $data;
    }

    protected function decodeMeta(?string $metaInput): ?array
    {
        if (blank($metaInput)) {
            return null;
        }

        $decoded = json_decode($metaInput, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw ValidationException::withMessages([
                'meta' => 'Meta harus berupa JSON yang valid.',
            ]);
        }

        return $decoded;
    }

    protected function storeIcon(UploadedFile $file, ?string $previousPath = null): string
    {
        $this->deleteStoredIcon($previousPath);

        return $file->store('services', 'public');
    }

    protected function deleteStoredIcon(?string $path): void
    {
        if (! $path || $this->isRemotePath($path) || Str::startsWith($path, 'storage/')) {
            return;
        }

        $disk = Storage::disk('public');

        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }

    protected function isRemotePath(?string $path): bool
    {
        if (! $path) {
            return false;
        }

        return Str::startsWith($path, ['http://', 'https://', '//', 'data:']);
    }
}
