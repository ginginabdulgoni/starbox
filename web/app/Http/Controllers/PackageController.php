<?php
namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PackageController extends Controller
{
    public function index(Request $request)
    {
        $packages = Package::query()
            ->orderBy('price')
            ->paginate(15);

        if ($request->wantsJson()) {
            return response()->json($packages);
        }

        return view('packages.index', compact('packages'));
    }

    public function create(Request $request)
    {
        $this->authorizeAdmin($request);

        return view('packages.create');
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin($request);

        $data = $this->validatePackage($request);
        $data['slug'] = Str::slug($data['name']);
        $data['is_device_limit_unlimited'] = $request->boolean('is_device_limit_unlimited');
        $data['is_active'] = $request->boolean('is_active', true);
        $data['allows_private_service'] = $request->boolean('allows_private_service', false);
        $data['allows_android_emulator'] = $request->boolean('allows_android_emulator', false);
        $data['allows_ios_simulator'] = $request->boolean('allows_ios_simulator', false);
        if ($data['is_device_limit_unlimited']) {
            $data['device_limit'] = null;
        }

        $package = Package::create($data);

        return redirect()
            ->route('packages.show', $package)
            ->with('status', 'Package created.');
    }

    public function show(Request $request, Package $package)
    {
        if ($request->wantsJson()) {
            return response()->json($package);
        }

        $wallet = $request->user()?->wallet;

        return view('packages.show', [
            'package' => $package,
            'wallet' => $wallet,
        ]);
    }

    public function edit(Request $request, Package $package)
    {
        $this->authorizeAdmin($request);

        return view('packages.edit', compact('package'));
    }

    public function update(Request $request, Package $package)
    {
        $this->authorizeAdmin($request);

        $data = $this->validatePackage($request, $package);
        $data['slug'] = Str::slug($data['name']);
        $data['is_device_limit_unlimited'] = $request->boolean('is_device_limit_unlimited');
        $data['is_active'] = $request->boolean('is_active', true);
        $data['allows_private_service'] = $request->boolean('allows_private_service', false);
        $data['allows_android_emulator'] = $request->boolean('allows_android_emulator', false);
        $data['allows_ios_simulator'] = $request->boolean('allows_ios_simulator', false);

        if ($data['is_device_limit_unlimited']) {
            $data['device_limit'] = null;
        }

        $package->update($data);

        return redirect()
            ->route('packages.show', $package)
            ->with('status', 'Package updated.');
    }

    public function destroy(Request $request, Package $package)
    {
        $this->authorizeAdmin($request);

        if ($package->users()->exists()) {
            return back()->withErrors(['package' => 'Cannot delete a package that is assigned to users.']);
        }

        $package->delete();

        if ($request->wantsJson()) {
            return response()->noContent();
        }

        return redirect()->route('packages.index')->with('status', 'Package deleted.');
    }

    private function validatePackage(Request $request, ?Package $package = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0'],
            'price_display' => ['nullable', 'string', 'max:255'],
            'billing_cycle' => ['required', 'string', 'max:50'],
            'billing_interval' => ['required', 'integer', 'min:1'],
            'device_limit' => ['nullable', 'integer', 'min:1'],
            'is_device_limit_unlimited' => ['nullable', 'boolean'],
            'allows_private_service' => ['nullable', 'boolean'],
            'allows_android_emulator' => ['nullable', 'boolean'],
            'allows_ios_simulator' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'limit_device_wa_gateway' => ['nullable', 'integer', 'min:0'],
            'limit_auto_reply' => ['nullable', 'integer', 'min:0'],
            'limit_broadcast_day' => ['nullable', 'integer', 'min:0'],
            'limit_remox_connections' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    private function authorizeAdmin(Request $request): void
    {
        if ($request->user()?->role !== 'admin') {
            abort(403);
        }
    }
}
