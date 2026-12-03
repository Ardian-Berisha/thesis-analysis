<?php

declare(strict_types=1);

namespace Src\Modules\Doctor\Application;

use Src\Modules\Doctor\Domain\ScheduleRepository;
use Src\Modules\Doctor\Domain\Slot;

final class ListDoctorSchedule
{
    public function __construct(private readonly ScheduleRepository $slots)
    {
    }

    /**
     * @return array{doctor_id: int, date: string, slots: list<array{id: int, starts_at: string, ends_at: string, is_reserved: bool}>}
     */
    public function forDoctorOnDate(int $doctorId, string $date): array
    {
        $slots = [];
        foreach ($this->slots->forDoctorOnDate($doctorId, $date) as $slot) {
            $slots[] = $this->slotPayload($slot);
        }

        return [
            'doctor_id' => $doctorId,
            'date' => $date,
            'slots' => $slots,
        ];
    }

    /**
     * @return array{id: int, starts_at: string, ends_at: string, is_reserved: bool}
     */
    private function slotPayload(Slot $slot): array
    {
        return [
            'id' => $slot->id,
            'starts_at' => $this->clock($slot->startsAt),
            'ends_at' => $this->clock($slot->endsAt),
            'is_reserved' => $slot->reserved,
        ];
    }

    private function clock(string $value): string
    {
        if (strlen($value) >= 8) {
            return substr($value, 0, 8);
        }

        return $value;
    }
}
