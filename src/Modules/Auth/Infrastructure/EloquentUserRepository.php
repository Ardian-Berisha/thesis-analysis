<?php

declare(strict_types=1);

namespace Src\Modules\Auth\Infrastructure;

use Src\Modules\Auth\Domain\User;
use Src\Modules\Auth\Domain\UserRepository;

final class EloquentUserRepository implements UserRepository
{
    public function findByEmail(string $email): ?User
    {
        $user = UserModel::query()->where('email', $email)->first();
        if ($user === null) {
            return null;
        }

        return new User(
            (int) $user->getKey(),
            (string) $user->email,
            (string) $user->password_hash,
        );
    }
}
