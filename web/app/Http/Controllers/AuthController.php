<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors([
                'email' => __('These credentials do not match our records.'),
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        $this->promoteFirstAdmin($request->user());

        return redirect()->intended(route('dashboard'));
    }

    public function showRegisterForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_code' => ['required', 'string', 'max:10'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'confirmed', 'min:8'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone_code' => $validated['phone_code'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'user',
            ...$this->defaultPackageAssignment(),
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        $this->promoteFirstAdmin($user);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function promoteFirstAdmin(User $user): void
    {
        $adminExists = User::where('role', 'admin')->exists();

        if (! $adminExists) {
            $user->forceFill(['role' => 'admin'])->save();
        }
    }

    private function defaultPackageAssignment(): array
    {
        $package = Package::query()
            ->where('is_active', true)
            ->orderBy('price')
            ->first();

        if (! $package) {
            return ['package_id' => null, 'package_expires_at' => null];
        }

        return [
            'package_id' => $package->id,
            'package_expires_at' => $package->price > 0
                ? now()->addMonths($package->billing_interval ?? 1)
                : now()->addYears(1),
        ];
    }
}
