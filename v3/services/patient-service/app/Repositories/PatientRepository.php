<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Patient;

final class PatientRepository
{
    public function find(int $id): ?Patient
    {
        return Patient::query()->whereKey($id)->first();
    }
}
