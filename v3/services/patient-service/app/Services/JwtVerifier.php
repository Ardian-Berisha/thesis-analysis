<?php

declare(strict_types=1);

namespace App\Services;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;

final class JwtVerifier
{
    public function assertValid(string $token): void
    {
        JWT::decode($token, new Key($this->publicKey(), 'RS256'));
    }

    private function publicKey(): string
    {
        $configured = getenv('JWT_PUBLIC_KEY');
        $path = ($configured === false || $configured === '') ? '/var/www/keys/public.pem' : $configured;
        $contents = @file_get_contents($path);
        if ($contents === false || $contents === '') {
            throw new RuntimeException('JWT key is missing: '.$path);
        }

        return $contents;
    }
}
