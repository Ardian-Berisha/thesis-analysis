<?php

declare(strict_types=1);

namespace Src\Modules\Patient\Application;

use Src\Modules\Patient\Domain\PatientRepository;
use Src\Shared\ApiException;

final class FindPatient
{
    public function __construct(private readonly PatientRepository $patients)
    {
    }

    /**
     * @return array{id: int, first_name: string, last_name: string, birth_date: string, national_id: string}
     */
    public function find(int $id): array
    {
        $patient = $this->patients->find($id);
        if ($patient === null) {
            throw new ApiException(404, 'Not found');
        }

        return [
            'id' => $patient->id,
            'first_name' => $patient->firstName,
            'last_name' => $patient->lastName,
            'birth_date' => substr($patient->birthDate, 0, 10),
            'national_id' => $patient->nationalId,
        ];
    }
}
