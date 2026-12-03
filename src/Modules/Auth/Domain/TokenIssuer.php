<?php

declare(strict_types=1);

namespace Src\Modules\Auth\Domain;

interface TokenIssuer
{
    public function issue(int $userId): string;

    public function verify(string $token): void;
}
