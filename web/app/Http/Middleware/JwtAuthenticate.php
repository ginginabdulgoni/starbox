<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JwtAuthenticate
{
    public function __construct(private JwtService $jwt)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return $this->unauthorized('Token missing.');
        }

        try {
            $payload = $this->jwt->decode($token);
        } catch (\Throwable $e) {
            return $this->unauthorized($e->getMessage());
        }

        $user = User::find($payload['sub'] ?? null);

        if (! $user) {
            return $this->unauthorized('User not found.');
        }

        auth()->setUser($user);
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }

    private function unauthorized(string $reason): JsonResponse
    {
        return response()->json([
            'message' => 'Unauthorized',
            'reason' => $reason,
        ], 401);
    }
}
