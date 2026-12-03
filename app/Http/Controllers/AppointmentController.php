<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\BookAppointmentRequest;
use App\Services\AppointmentService;
use Illuminate\Http\JsonResponse;

final class AppointmentController extends Controller
{
    public function store(BookAppointmentRequest $request, AppointmentService $appointments): JsonResponse
    {
        $appointment = $appointments->book(
            (int) $request->validated('patient_id'),
            (int) $request->validated('doctor_id'),
            (int) $request->validated('slot_id'),
        );

        return response()->json($appointment, 201);
    }
}
