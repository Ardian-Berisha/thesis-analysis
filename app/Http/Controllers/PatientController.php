<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\PatientService;
use Illuminate\Http\JsonResponse;

final class PatientController extends Controller
{
    public function show(string $id, PatientService $patients): JsonResponse
    {
        return response()->json($patients->find((int) $id));
    }
}
