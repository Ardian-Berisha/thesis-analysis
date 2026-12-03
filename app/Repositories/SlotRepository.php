<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Slot;
use Illuminate\Support\Collection;

final class SlotRepository
{
    public function lockById(int $id): ?Slot
    {
        return Slot::query()->whereKey($id)->lockForUpdate()->first();
    }

    public function markReserved(int $id): void
    {
        Slot::query()->whereKey($id)->update(['is_reserved' => 1]);
    }

    /**
     * @return Collection<int, Slot>
     */
    public function forDoctorOnDate(int $doctorId, string $date): Collection
    {
        return Slot::query()
            ->where('doctor_id', $doctorId)
            ->where('slot_date', $date)
            ->orderBy('starts_at')
            ->get();
    }
}
