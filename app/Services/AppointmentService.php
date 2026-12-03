<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AppointmentRepository;
use App\Repositories\PatientRepository;
use App\Repositories\SlotRepository;
use App\Support\ApiException;
use App\Support\BookingStepFault;
use App\Support\FaultFlags;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class AppointmentService
{
    public function __construct(
        private readonly PatientRepository $patients,
        private readonly SlotRepository $slots,
        private readonly AppointmentRepository $appointments,
        private readonly NotificationService $notifications,
        private readonly FaultFlags $faults,
    ) {
    }

    /**
     * @return array{id: int, patient_id: int, doctor_id: int, slot_id: int, status: string}
     */
    public function book(int $patientId, int $doctorId, int $slotId): array
    {
        $appointmentId = DB::transaction(function () use ($patientId, $doctorId, $slotId): int {
            $slot = $this->slots->lockById($slotId);
            if ($slot === null) {
                throw new ApiException(404, 'Not found');
            }

            if ($this->patients->find($patientId) === null) {
                throw new ApiException(404, 'Not found');
            }

            if ((int) $slot->doctor_id !== $doctorId) {
                throw new ApiException(422, 'Slot does not belong to this doctor');
            }

            if ((int) ($slot->getAttributes()['is_reserved'] ?? 0) === 1) {
                throw new ApiException(409, 'Slot already reserved');
            }

            $this->slots->markReserved($slotId);

            if ($this->faults->booking() === 'throw') {
                throw new BookingStepFault('BOOKING_FAULT_BETWEEN_STEPS');
            }

            return $this->appointments->create($patientId, $doctorId, $slotId);
        });

        try {
            $this->notifications->send($appointmentId);
        } catch (Throwable $e) {
            Log::error('Notification send failed', [
                'appointment_id' => $appointmentId,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
        }

        return [
            'id' => $appointmentId,
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'slot_id' => $slotId,
            'status' => 'booked',
        ];
    }
}
