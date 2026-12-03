<?php

declare(strict_types=1);

namespace Src\Modules\Patient\Http;

use Illuminate\Http\JsonResponse;
use Src\Modules\Patient\Application\FindPatient;

final class PatientController
{
    public function show(string $id, FindPatient $patients): JsonResponse
    {
        return response()->json($patients->find((int) $id));
    }
}
