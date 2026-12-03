<?php

declare(strict_types=1);

namespace Src\Modules\Auth\Infrastructure;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;
use Src\Modules\Auth\Domain\TokenIssuer;

final class JwtTokenIssuer implements TokenIssuer
{
    private const TTL_SECONDS = 3600;

    public function issue(int $userId): string
    {
        $now = time();

        return JWT::encode([
            'sub' => (string) $userId,
            'iat' => $now,
            'exp' => $now + self::TTL_SECONDS,
        ], $this->privateKey(), 'RS256');
    }

    public function verify(string $token): void
    {
        JWT::decode($token, new Key($this->publicKey(), 'RS256'));
    }

    private function privateKey(): string
    {
        return $this->readKey($this->path('JWT_PRIVATE_KEY', '/var/www/keys/private.pem'));
    }

    private function publicKey(): string
    {
        return $this->readKey($this->path('JWT_PUBLIC_KEY', '/var/www/keys/public.pem'));
    }

    private function path(string $envKey, string $default): string
    {
        $value = getenv($envKey);

        return ($value === false || $value === '') ? $default : $value;
    }

    private function readKey(string $path): string
    {
        $contents = @file_get_contents($path);
        if ($contents === false || $contents === '') {
            throw new RuntimeException('JWT key is missing: '.$path);
        }

        return $contents;
    }
}
