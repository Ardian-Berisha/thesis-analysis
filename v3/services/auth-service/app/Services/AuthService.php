<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\UserRepository;
use App\Support\ApiException;

final class AuthService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly JwtSigner $tokens,
    ) {
    }

    public function login(string $email, string $password): string
    {
        $user = $this->users->findByEmail($email);
        $hash = $user === null ? '' : (string) $user->password_hash;

        if ($user === null || ! password_verify($password, $hash)) {
            throw new ApiException(401, 'Unauthorized');
        }

        return $this->tokens->issue((int) $user->getKey());
    }
}
