<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ScheduleRequest;
use App\Services\ScheduleService;
use Illuminate\Http\JsonResponse;

final class ScheduleController extends Controller
{
    public function index(ScheduleRequest $request, ScheduleService $schedules): JsonResponse
    {
        return response()->json($schedules->forDoctorOnDate(
            (int) $request->validated('doctor_id'),
            (string) $request->validated('date'),
        ));
    }
}
