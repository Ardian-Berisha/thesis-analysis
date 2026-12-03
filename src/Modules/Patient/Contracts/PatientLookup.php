<?php

declare(strict_types=1);

namespace Src\Modules\Patient\Contracts;

interface PatientLookup
{
    public function exists(int $patientId): bool;
}
