<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\BookAppointmentRequest;
use App\Services\BookAppointment;
use Illuminate\Http\JsonResponse;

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
