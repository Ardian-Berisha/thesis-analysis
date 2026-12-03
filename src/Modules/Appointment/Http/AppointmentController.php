<?php

declare(strict_types=1);

namespace Src\Modules\Appointment\Http;

use Illuminate\Http\JsonResponse;
use Src\Modules\Appointment\Application\BookAppointment;

final class AppointmentController
{
    public function store(BookAppointmentRequest $request, BookAppointment $appointments): JsonResponse
    {
        $appointment = $appointments->book(
            (int) $request->validated('patient_id'),
            (int) $request->validated('doctor_id'),
            (int) $request->validated('slot_id'),
        );

        return response()->json($appointment, 201);
    }
}
