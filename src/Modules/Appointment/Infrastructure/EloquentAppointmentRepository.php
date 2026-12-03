<?php

declare(strict_types=1);

namespace Src\Modules\Appointment\Infrastructure;

use Src\Modules\Appointment\Domain\AppointmentRepository;

final class EloquentAppointmentRepository implements AppointmentRepository
{
    public function create(int $patientId, int $doctorId, int $slotId): int
    {
        $appointment = new AppointmentModel();
        $appointment->patient_id = $patientId;
        $appointment->doctor_id = $doctorId;
        $appointment->slot_id = $slotId;
        $appointment->status = 'booked';
        $appointment->save();

        return (int) $appointment->getKey();
    }
}
