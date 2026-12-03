<?php

declare(strict_types=1);

namespace Src\Modules\Doctor\Contracts;

final readonly class LockedSlot
{
    public function __construct(
        public int $id,
        public int $doctorId,
        public bool $reserved,
    ) {
    }
}
