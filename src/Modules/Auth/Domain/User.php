<?php

declare(strict_types=1);

namespace Src\Modules\Auth\Domain;

final readonly class User
{
    public function __construct(
        public int $id,
        public string $email,
        public string $passwordHash,
    ) {
    }
}
