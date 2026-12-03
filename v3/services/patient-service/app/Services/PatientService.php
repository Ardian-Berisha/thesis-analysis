<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\PatientRepository;
use App\Support\ApiException;

final class PatientService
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

        $raw = $patient->getAttributes();

        return [
            'id' => (int) $patient->getKey(),
            'first_name' => (string) ($raw['first_name'] ?? ''),
            'last_name' => (string) ($raw['last_name'] ?? ''),
            'birth_date' => substr((string) ($raw['birth_date'] ?? ''), 0, 10),
            'national_id' => (string) ($raw['national_id'] ?? ''),
        ];
    }
}
