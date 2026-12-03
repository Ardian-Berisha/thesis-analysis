<?php

declare(strict_types=1);

namespace Src\Modules\Patient\Infrastructure;

use Src\Modules\Patient\Contracts\PatientLookup;
use Src\Modules\Patient\Domain\Patient;
use Src\Modules\Patient\Domain\PatientRepository;

final class EloquentPatientRepository implements PatientRepository, PatientLookup
{
    public function find(int $id): ?Patient
    {
        $patient = PatientModel::query()->find($id);
        if ($patient === null) {
            return null;
        }

        return new Patient(
            (int) $patient->getKey(),
            (string) $patient->first_name,
            (string) $patient->last_name,
            (string) $patient->birth_date,
            (string) $patient->national_id,
        );
    }

    public function exists(int $patientId): bool
    {
        return $this->find($patientId) !== null;
    }
}
