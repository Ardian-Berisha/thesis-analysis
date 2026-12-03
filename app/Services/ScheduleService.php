<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Slot;
use App\Repositories\SlotRepository;

final class ScheduleService
{
    public function __construct(private readonly SlotRepository $slots)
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
        $raw = $slot->getAttributes();

        return [
            'id' => (int) $slot->getKey(),
            'starts_at' => $this->clock($raw['starts_at'] ?? ''),
            'ends_at' => $this->clock($raw['ends_at'] ?? ''),
            'is_reserved' => (int) ($raw['is_reserved'] ?? 0) === 1,
        ];
    }

    private function clock(mixed $value): string
    {
        $text = (string) $value;
        if (strlen($text) >= 8) {
            return substr($text, 0, 8);
        }

        return $text;
    }
}
