<?php

declare(strict_types=1);

namespace Src\Modules\Auth\Application;

use Src\Modules\Auth\Domain\TokenIssuer;
use Src\Modules\Auth\Domain\UserRepository;
use Src\Shared\ApiException;

final class AuthenticateUser
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly TokenIssuer $tokens,
    ) {
    }

    public function login(string $email, string $password): string
    {
        $user = $this->users->findByEmail($email);
        $hash = $user === null ? '' : $user->passwordHash;

        if ($user === null || ! password_verify($password, $hash)) {
            throw new ApiException(401, 'Unauthorized');
        }

        return $this->tokens->issue($user->id);
    }
}
