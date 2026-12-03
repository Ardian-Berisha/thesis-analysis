<?php

declare(strict_types=1);

namespace Src\Modules\Appointment\Domain;

interface AppointmentRepository
{
    public function create(int $patientId, int $doctorId, int $slotId): int;
}
