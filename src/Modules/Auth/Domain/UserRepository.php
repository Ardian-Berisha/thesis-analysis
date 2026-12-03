<?php

declare(strict_types=1);

namespace Src\Modules\Auth\Domain;

interface UserRepository
{
    public function findByEmail(string $email): ?User;
}
