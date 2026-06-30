<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\RefreshToken;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class JwtAuthController extends Controller
{
    public function __construct(private JwtService $jwt)
    {
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_code' => ['required', 'string', 'max:10'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'min:8', 'confirmed'],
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

        return $this->respondWithTokens($user->load('package'), 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $this->ensureUserPackage($user);

        return $this->respondWithTokens($user->load('package'));
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->ensureUserPackage($user);
        $user->load('package');

        return response()->json([
            'user' => $this->userPayload($user),
        ]);
    }

    public function refresh(Request $request): JsonResponse
    {
        $data = $request->validate([
            'refresh_token' => ['required', 'string'],
        ]);

        $hashed = hash('sha256', $data['refresh_token']);

        $record = RefreshToken::where('token', $hashed)->first();

        if (! $record || $record->expires_at->isPast()) {
            return response()->json([
                'message' => 'Invalid refresh token.',
            ], 401);
        }

        $user = $record->user;

        $record->delete(); // rotate

        if (! $user) {
            return response()->json(['message' => 'User not found.'], 401);
        }

        return $this->respondWithTokens($user->load('package'));
    }

    private function tokenResponse(User $user): array
    {
        $ttl = (int) config('auth.jwt_ttl', 3600);

        return [
            'token' => $this->jwt->encode([
                'sub' => $user->id,
                'role' => $user->role,
            ], $ttl),
            'token_type' => 'Bearer',
            'expires_in' => $ttl,
        ];
    }

    private function respondWithTokens(User $user, int $status = 200): JsonResponse
    {
        return response()->json([
            'user' => $this->userPayload($user),
            ...$this->tokenResponse($user),
            'refresh_token' => $this->issueRefreshToken($user),
        ], $status);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone_code' => $user->phone_code,
            'phone' => $user->phone,
            'role' => $user->role,
            'package' => $this->planPayload($user->package),
            'device_limit' => $this->planDeviceLimit($user->package),
            'package_expires_at' => optional($user->package_expires_at)->toIso8601String(),
        ];
    }

    private function planPayload(?Package $package): ?array
    {
        if (! $package) {
            return null;
        }

        return [
            'id' => $package->id,
            'name' => $package->name,
            'device_limit' => $this->planDeviceLimit($package),
            'is_unlimited' => (bool) $package->is_device_limit_unlimited,
            'price_display' => $package->price_display,
            'allows_private_service' => (bool) $package->allows_private_service,
            'allows_android_emulator' => (bool) $package->allows_android_emulator,
            'allows_ios_simulator' => (bool) $package->allows_ios_simulator,
            'limit_device_wa_gateway' => (bool)$package->limit_device_wa_gateway,
            'limit_auto_reply' => (bool)$package->limit_auto_reply,
            'limit_broadcast_day' => (bool)$package->limit_broadcast_day,
        ];
    }

    private function planDeviceLimit(?Package $package): ?int
    {
        if (! $package) {
            return null;
        }

        return $package->is_device_limit_unlimited ? null : $package->device_limit;
    }

    private function defaultPackageAssignment(?int $preferredPackageId = null): array
    {
        $package = $preferredPackageId
            ? Package::find($preferredPackageId)
            : Package::query()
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

    private function ensureUserPackage(User $user): void
    {
        if ($user->package_id) {
            if (! $user->package_expires_at) {
                $assignment = $this->defaultPackageAssignment($user->package_id);
                $user->forceFill(['package_expires_at' => $assignment['package_expires_at']])->save();
            }

            return;
        }

        $user->forceFill($this->defaultPackageAssignment())->save();
    }

    private function issueRefreshToken(User $user): string
    {
        $plain = Str::uuid()->toString().Str::random(40);

        $hashed = hash('sha256', $plain);

        RefreshToken::where('user_id', $user->id)->delete();

        RefreshToken::create([
            'user_id' => $user->id,
            'token' => $hashed,
            'expires_at' => now()->addDays((int) config('auth.refresh_ttl', 30)),
        ]);

        return $plain;
    }
}
