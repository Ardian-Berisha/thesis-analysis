<?php

declare(strict_types=1);

namespace Src\Modules\Doctor\Infrastructure;

use Src\Modules\Doctor\Contracts\DoctorSlotReservation;
use Src\Modules\Doctor\Contracts\LockedSlot;
use Src\Modules\Doctor\Domain\ScheduleRepository;
use Src\Modules\Doctor\Domain\Slot;

final class EloquentSlotRepository implements ScheduleRepository, DoctorSlotReservation
{
    public function lockForUpdate(int $slotId): ?LockedSlot
    {
        $slot = SlotModel::query()->whereKey($slotId)->lockForUpdate()->first();
        if ($slot === null) {
            return null;
        }

        $raw = $slot->getAttributes();

        return new LockedSlot(
            (int) $slot->getKey(),
            (int) $slot->doctor_id,
            (int) ($raw['is_reserved'] ?? 0) === 1,
        );
    }

    public function markReserved(int $slotId): void
    {
        SlotModel::query()->whereKey($slotId)->update(['is_reserved' => 1]);
    }

    public function forDoctorOnDate(int $doctorId, string $date): array
    {
        $slots = [];
        $rows = SlotModel::query()
            ->where('doctor_id', $doctorId)
            ->where('slot_date', $date)
            ->orderBy('starts_at')
            ->get();

        foreach ($rows as $row) {
            $raw = $row->getAttributes();
            $slots[] = new Slot(
                (int) $row->getKey(),
                (string) ($raw['starts_at'] ?? ''),
                (string) ($raw['ends_at'] ?? ''),
                (int) ($raw['is_reserved'] ?? 0) === 1,
            );
        }

        return $slots;
    }
}
