<?php

declare(strict_types=1);

namespace Src\Modules\Patient\Domain;

interface PatientRepository
{
    public function find(int $id): ?Patient;
}
