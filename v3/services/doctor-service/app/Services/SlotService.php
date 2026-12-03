<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\SlotRepository;
use App\Support\ApiException;
use Illuminate\Support\Facades\DB;

final class SlotService
{
    public function __construct(private readonly SlotRepository $slots)
    {
    }

    /**
     * @return array{reserved: bool, already_held: bool}
     */
    public function reserve(int $id, string $holder, ?int $doctorId): array
    {
        $alreadyHeld = DB::transaction(function () use ($id, $holder, $doctorId): bool {
            $slot = $this->slots->lock($id);
            if ($slot === null) {
                throw new ApiException(404, 'Not found');
            }

            if ($doctorId !== null && (int) $slot->doctor_id !== $doctorId) {
                throw new ApiException(422, 'Slot does not belong to this doctor');
            }

            $raw = $slot->getAttributes();
            $reserved = (int) ($raw['is_reserved'] ?? 0) === 1;
            $reservedBy = $raw['reserved_by'] ?? null;
            $reservedBy = $reservedBy === null ? null : (string) $reservedBy;

            if ($reserved) {
                if ($reservedBy !== null && $reservedBy !== '' && $reservedBy === $holder) {
                    return true;
                }

                throw new ApiException(409, 'Slot already reserved');
            }

            $slot->is_reserved = 1;
            $slot->reserved_by = $holder;
            $slot->save();

            return false;
        });

        return [
            'reserved' => true,
            'already_held' => $alreadyHeld,
        ];
    }

    public function release(int $id, string $holder): void
    {
        DB::transaction(function () use ($id, $holder): void {
            $slot = $this->slots->lock($id);
            if ($slot === null) {
                throw new ApiException(404, 'Not found');
            }

            $raw = $slot->getAttributes();
            $reserved = (int) ($raw['is_reserved'] ?? 0) === 1;
            $reservedBy = $raw['reserved_by'] ?? null;
            $reservedBy = $reservedBy === null ? null : (string) $reservedBy;

            if ($reserved && $reservedBy !== $holder) {
                throw new ApiException(409, 'Slot already reserved');
            }

            $slot->is_reserved = 0;
            $slot->reserved_by = null;
            $slot->save();
        });
    }

    /**
     * @return array{slot_ids: list<int>}
     */
    public function reserved(): array
    {
        return ['slot_ids' => $this->slots->reservedIds()];
    }
}
