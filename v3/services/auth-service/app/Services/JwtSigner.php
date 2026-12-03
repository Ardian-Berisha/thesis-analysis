<?php

declare(strict_types=1);

namespace App\Services;

use Firebase\JWT\JWT;
use RuntimeException;

final class JwtSigner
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

    private function privateKey(): string
    {
        $configured = getenv('JWT_PRIVATE_KEY');
        $path = ($configured === false || $configured === '') ? '/var/www/keys/private.pem' : $configured;
        $contents = @file_get_contents($path);
        if ($contents === false || $contents === '') {
            throw new RuntimeException('JWT key is missing: '.$path);
        }

        return $contents;
    }
}
