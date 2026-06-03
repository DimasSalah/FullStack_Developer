<?php

namespace App\Services;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;

class JwtService
{
    public function issue(User $user): string
    {
        $now = Carbon::now();
        $jti = (string) Str::uuid();
        $expiresAt = $now->copy()->addHours(8);

        ApiToken::create([
            'user_id' => $user->id,
            'jti' => $jti,
            'expires_at' => $expiresAt,
        ]);

        return $this->encode([
            'iss' => config('app.url'),
            'sub' => $user->id,
            'jti' => $jti,
            'iat' => $now->timestamp,
            'exp' => $expiresAt->timestamp,
        ]);
    }

    public function userFromToken(string $token): ?User
    {
        $payload = $this->decode($token);
        $apiToken = ApiToken::query()
            ->where('jti', $payload['jti'] ?? null)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if (! $apiToken || (int) ($payload['sub'] ?? 0) !== $apiToken->user_id) {
            return null;
        }

        return $apiToken->user;
    }

    public function revoke(string $token): void
    {
        $payload = $this->decode($token);

        ApiToken::where('jti', $payload['jti'] ?? null)->update(['revoked_at' => now()]);
    }

    public function decode(string $token): array
    {
        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw new RuntimeException('Invalid token.');
        }

        [$header, $payload, $signature] = $parts;
        $expected = $this->sign($header.'.'.$payload);

        if (! hash_equals($expected, $signature)) {
            throw new RuntimeException('Invalid token signature.');
        }

        $data = json_decode($this->base64UrlDecode($payload), true);

        if (! is_array($data) || ($data['exp'] ?? 0) < time()) {
            throw new RuntimeException('Expired token.');
        }

        return $data;
    }

    private function encode(array $payload): string
    {
        $header = $this->base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'HS256']));
        $body = $this->base64UrlEncode(json_encode($payload));

        return $header.'.'.$body.'.'.$this->sign($header.'.'.$body);
    }

    private function sign(string $value): string
    {
        return $this->base64UrlEncode(hash_hmac('sha256', $value, config('app.key'), true));
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/'));
    }
}
