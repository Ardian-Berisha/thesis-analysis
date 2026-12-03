<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Slot;
use Illuminate\Support\Collection;

final class SlotRepository
{
    public function lock(int $id): ?Slot
    {
        return Slot::query()->whereKey($id)->lockForUpdate()->first();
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
            ->orderBy('id')
            ->get();
    }

    /**
     * @return list<int>
     */
    public function reservedIds(): array
    {
        $ids = [];
        foreach (Slot::query()->where('is_reserved', 1)->orderBy('id')->pluck('id') as $id) {
            $ids[] = (int) $id;
        }

        return $ids;
    }
}
