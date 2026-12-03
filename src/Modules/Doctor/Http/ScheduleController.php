<?php

declare(strict_types=1);

namespace Src\Modules\Doctor\Http;

use Illuminate\Http\JsonResponse;
use Src\Modules\Doctor\Application\ListDoctorSchedule;

final class ScheduleController
{
    public function index(ScheduleRequest $request, ListDoctorSchedule $schedules): JsonResponse
    {
        return response()->json($schedules->forDoctorOnDate(
            (int) $request->validated('doctor_id'),
            (string) $request->validated('date'),
        ));
    }
}
