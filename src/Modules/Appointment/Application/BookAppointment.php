<?php

declare(strict_types=1);

namespace Src\Modules\Appointment\Application;

use Illuminate\Database\ConnectionInterface;
use Psr\Log\LoggerInterface;
use Src\Modules\Appointment\Domain\AppointmentRepository;
use Src\Modules\Appointment\Domain\BookedAppointment;
use Src\Modules\Doctor\Contracts\DoctorSlotReservation;
use Src\Modules\Notification\Contracts\AppointmentNotifier;
use Src\Modules\Patient\Contracts\PatientLookup;
use Src\Shared\ApiException;
use Src\Shared\FaultFlags;
use Throwable;

final class BookAppointment
{
    public function __construct(
        private readonly ConnectionInterface $connection,
        private readonly PatientLookup $patients,
        private readonly DoctorSlotReservation $slots,
        private readonly AppointmentRepository $appointments,
        private readonly AppointmentNotifier $notifications,
        private readonly FaultFlags $faults,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @return array{id: int, patient_id: int, doctor_id: int, slot_id: int, status: string}
     */
    public function book(int $patientId, int $doctorId, int $slotId): array
    {
        $appointmentId = $this->connection->transaction(function () use ($patientId, $doctorId, $slotId): int {
            $slot = $this->slots->lockForUpdate($slotId);
            if ($slot === null) {
                throw new ApiException(404, 'Not found');
            }

            if (! $this->patients->exists($patientId)) {
                throw new ApiException(404, 'Not found');
            }

            if ($slot->doctorId !== $doctorId) {
                throw new ApiException(422, 'Slot does not belong to this doctor');
            }

            if ($slot->reserved) {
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
            $this->logger->error('Notification send failed', [
                'appointment_id' => $appointmentId,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);
        }

        return (new BookedAppointment($appointmentId, $patientId, $doctorId, $slotId))->toPayload();
    }
}
