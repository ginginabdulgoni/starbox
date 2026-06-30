<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $usersQuery = User::query()
            ->with('package')
            ->latest();

        if ($request->filled('role')) {
            $usersQuery->where('role', $request->input('role'));
        }

        if ($request->filled('package_id')) {
            $usersQuery->where('package_id', $request->integer('package_id'));
        }

        if ($search = $request->input('search')) {
            $usersQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $users = $usersQuery->paginate(15)->withQueryString();
        $packages = Package::query()->where('is_active', true)->orderBy('price')->get();
        $filters = $request->only(['role', 'package_id', 'search']);

        if ($request->wantsJson()) {
            return response()->json($users);
        }

        return response()->view('users.index', compact('users', 'packages', 'filters'));
    }

    public function show(Request $request, User $user)
    {
        $user->load('package', 'wallet');

        if ($request->wantsJson()) {
            return response()->json($user);
        }

        return response()->view('users.show', compact('user'));
    }

    public function edit(User $user)
    {
        $packages = Package::query()
            ->where('is_active', true)
            ->orderBy('price')
            ->get();

        return view('users.edit', compact('user', 'packages'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone_code' => ['nullable', 'string', 'max:10'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(['admin', 'user'])],
            'package_id' => ['nullable', 'exists:packages,id'],
            'package_expires_at' => ['nullable', 'date'],
        ]);

        $originalPackageId = $user->package_id;
        $user->fill($validated);

        $packageId = $user->package_id;
        $expiresInput = $request->input('package_expires_at');

        if ($packageId) {
            $package = Package::find($packageId);

            if ($package) {
                if ($expiresInput) {
                    $user->package_expires_at = Carbon::parse($expiresInput);
                } elseif ($packageId !== $originalPackageId || ! $user->package_expires_at) {
                    $user->package_expires_at = $this->calculateExpiry($package);
                }
            } else {
                $user->package_id = null;
                $user->package_expires_at = null;
            }
        } else {
            $user->package_expires_at = null;
        }

        $user->save();

        return redirect()
            ->route('users.show', $user)
            ->with('status', 'User updated successfully.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($request->user()->is($user)) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }

        $user->delete();

        if ($request->wantsJson()) {
            return response()->noContent();
        }

        return redirect()->route('users.index')->with('status', 'User deleted.');
    }

    public function resetPassword(Request $request, User $user)
    {
        $request->validateWithBag('passwordReset', [
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->update(['password' => $request->input('password')]);

        return redirect()
            ->route('users.edit', $user)
            ->with('status', 'Password berhasil direset.');
    }

    private function calculateExpiry(Package $package): Carbon
    {
        $interval = max(1, $package->billing_interval ?? 1);

        return $package->price > 0
            ? now()->addMonths($interval)
            : now()->addYears(1);
    }
}
