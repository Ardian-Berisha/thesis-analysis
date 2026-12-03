<?php

declare(strict_types=1);

namespace Src\Modules\Appointment\Domain;

final readonly class BookedAppointment
{
    public function __construct(
        public int $id,
        public int $patientId,
        public int $doctorId,
        public int $slotId,
    ) {
    }

    /**
     * @return array{id: int, patient_id: int, doctor_id: int, slot_id: int, status: string}
     */
    public function toPayload(): array
    {
        return [
            'id' => $this->id,
            'patient_id' => $this->patientId,
            'doctor_id' => $this->doctorId,
            'slot_id' => $this->slotId,
            'status' => 'booked',
        ];
    }
}
