<?php

declare(strict_types=1);

namespace Src\Modules\Doctor\Contracts;

interface DoctorSlotReservation
{
    public function lockForUpdate(int $slotId): ?LockedSlot;

    public function markReserved(int $slotId): void;
}
