<?php

declare(strict_types=1);

namespace Src\Modules\Patient\Domain;

final readonly class Patient
{
    public function __construct(
        public int $id,
        public string $firstName,
        public string $lastName,
        public string $birthDate,
        public string $nationalId,
    ) {
    }
}
