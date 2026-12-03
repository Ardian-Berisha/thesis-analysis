<?php

declare(strict_types=1);

namespace Src\Modules\Doctor\Domain;

interface ScheduleRepository
{
    /**
     * @return list<Slot>
     */
    public function forDoctorOnDate(int $doctorId, string $date): array;
}
