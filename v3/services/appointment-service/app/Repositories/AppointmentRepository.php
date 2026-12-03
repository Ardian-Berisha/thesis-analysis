<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Appointment;

final class AppointmentRepository
{
    public function create(int $patientId, int $doctorId, int $slotId): int
    {
        $appointment = new Appointment();
        $appointment->patient_id = $patientId;
        $appointment->doctor_id = $doctorId;
        $appointment->slot_id = $slotId;
        $appointment->status = 'booked';
        $appointment->save();

        return (int) $appointment->getKey();
    }

    public function existsForSlot(int $slotId): bool
    {
        return Appointment::query()->where('slot_id', $slotId)->exists();
    }
}
