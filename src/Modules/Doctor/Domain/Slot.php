<?php

declare(strict_types=1);

namespace Src\Modules\Doctor\Domain;

final readonly class Slot
{
    public function __construct(
        public int $id,
        public string $startsAt,
        public string $endsAt,
        public bool $reserved,
    ) {
    }
}
