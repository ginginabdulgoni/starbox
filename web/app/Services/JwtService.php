<?php

namespace App\Services;

use Illuminate\Support\Str;
use RuntimeException;

class JwtService
{
    public function __construct(private ?string $secret = null)
    {
        $this->secret = $this->prepareSecret($secret ?? config('app.key', 'jwt-secret'));
    }

    public function encode(array $claims, int $ttlSeconds = 3600): string
    {
        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $now = now()->timestamp;

        $payload = array_merge([
            'iat' => $now,
            'exp' => $now + $ttlSeconds,
        ], $claims);

        $segments = [
            $this->base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES)),
            $this->base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES)),
        ];

        $signature = $this->sign(implode('.', $segments));
        $segments[] = $signature;

        return implode('.', $segments);
    }

    public function decode(string $token): array
    {
        $segments = explode('.', $token);

        if (count($segments) !== 3) {
            throw new RuntimeException('Malformed token.');
        }

        [$encodedHeader, $encodedPayload, $signature] = $segments;

        $expectedSignature = $this->sign($encodedHeader.'.'.$encodedPayload);

        if (! hash_equals($expectedSignature, $signature)) {
            throw new RuntimeException('Invalid signature.');
        }

        $payload = json_decode($this->base64UrlDecode($encodedPayload), true);

        if (! is_array($payload)) {
            throw new RuntimeException('Invalid payload.');
        }

        $expiresAt = $payload['exp'] ?? null;

        if (! $expiresAt || $expiresAt < now()->timestamp) {
            throw new RuntimeException('Token expired.');
        }

        return $payload;
    }

    private function sign(string $message): string
    {
        $hash = hash_hmac('sha256', $message, $this->secret, true);

        return $this->base64UrlEncode($hash);
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/'));
    }

    private function prepareSecret(string $secret): string
    {
        if (Str::startsWith($secret, 'base64:')) {
            $decoded = base64_decode(substr($secret, 7), true);

            if ($decoded !== false) {
                return $decoded;
            }
        }

        return $secret;
    }
}
