<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\AppointmentRepository;
use App\Support\ApiException;
use App\Support\FaultFlags;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Http;
use Psr\Log\LoggerInterface;
use Throwable;

final class BookAppointment
{
    private const HOLDER = 'appointment-service';

    private const TIMEOUT_SECONDS = 2;

    private const RELEASE_ATTEMPTS = 3;

    public function __construct(
        private readonly AppointmentRepository $appointments,
        private readonly FaultFlags $faults,
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @return array{id: int, patient_id: int, doctor_id: int, slot_id: int, status: string}
     */
    public function book(int $patientId, int $doctorId, int $slotId): array
    {
        $this->assertPatientExists($patientId);
        $alreadyHeld = $this->reserve($slotId, $doctorId);

        if ($alreadyHeld && $this->appointments->existsForSlot($slotId)) {
            throw new ApiException(409, 'Slot already reserved');
        }

        try {
            if ($this->faults->booking() === 'throw') {
                $this->logger->error('booking fault between steps', [
                    'slot_id' => $slotId,
                    'timestamp' => date(DATE_ATOM),
                ]);
                throw new BookingStepFault('BOOKING_FAULT_BETWEEN_STEPS');
            }

            $id = $this->appointments->create($patientId, $doctorId, $slotId);
        } catch (Throwable $e) {
            if ($this->isDuplicateKey($e)) {
                throw new ApiException(409, 'Slot already reserved');
            }

            $this->compensate($slotId);
            throw $e;
        }

        $this->notify($id);

        return [
            'id' => $id,
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'slot_id' => $slotId,
            'status' => 'booked',
        ];
    }

    private function assertPatientExists(int $patientId): void
    {
        $response = $this->request()->get($this->base('PATIENT_SERVICE_URL', 'http://patient-service').'/internal/patients/'.$patientId);
        if ($response->status() === 404) {
            throw new ApiException(404, 'Not found');
        }
        if (! $response->successful()) {
            throw new \RuntimeException('Patient lookup failed with status '.$response->status());
        }
    }

    private function reserve(int $slotId, int $doctorId): bool
    {
        $response = $this->request()->post(
            $this->base('DOCTOR_SERVICE_URL', 'http://doctor-service').'/internal/slots/'.$slotId.'/reserve',
            [
                'holder' => self::HOLDER,
                'doctor_id' => $doctorId,
            ],
        );

        if ($response->status() === 404) {
            throw new ApiException(404, 'Not found');
        }
        if ($response->status() === 409) {
            throw new ApiException(409, 'Slot already reserved');
        }
        if ($response->status() === 422) {
            throw new ApiException(422, 'Slot does not belong to this doctor');
        }
        if (! $response->successful()) {
            throw new \RuntimeException('Slot reserve failed with status '.$response->status());
        }

        return $response->json('already_held') === true;
    }

    private function compensate(int $slotId): void
    {
        if ($this->faults->skipCompensation()) {
            $this->logger->error('slot release skipped', [
                'slot_id' => $slotId,
                'timestamp' => date(DATE_ATOM),
                'reason' => 'BOOKING_FAULT_NO_COMPENSATION',
            ]);

            return;
        }

        $url = $this->base('DOCTOR_SERVICE_URL', 'http://doctor-service').'/internal/slots/'.$slotId.'/release';
        for ($attempt = 1; $attempt <= self::RELEASE_ATTEMPTS; $attempt++) {
            $this->logger->error('slot release attempt', [
                'slot_id' => $slotId,
                'attempt' => $attempt,
                'timestamp' => date(DATE_ATOM),
            ]);

            try {
                $response = $this->request()->post($url, ['holder' => self::HOLDER]);
                $this->logger->error('slot release response', [
                    'slot_id' => $slotId,
                    'attempt' => $attempt,
                    'status' => $response->status(),
                    'timestamp' => date(DATE_ATOM),
                ]);
                if ($response->successful()) {
                    return;
                }
            } catch (Throwable $e) {
                $this->logger->error('slot release failed', [
                    'slot_id' => $slotId,
                    'attempt' => $attempt,
                    'timestamp' => date(DATE_ATOM),
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }

    private function notify(int $appointmentId): void
    {
        try {
            $response = $this->request()->post(
                $this->base('NOTIFICATION_SERVICE_URL', 'http://notification-service').'/internal/notify',
                ['appointment_id' => $appointmentId],
            );
            if (! $response->successful()) {
                $this->logger->error('Notification send failed', [
                    'appointment_id' => $appointmentId,
                    'status' => $response->status(),
                    'timestamp' => date(DATE_ATOM),
                ]);
            }
        } catch (Throwable $e) {
            $this->logger->error('Notification send failed', [
                'appointment_id' => $appointmentId,
                'exception' => $e::class,
                'message' => $e->getMessage(),
                'timestamp' => date(DATE_ATOM),
            ]);
        }
    }

    private function request(): \Illuminate\Http\Client\PendingRequest
    {
        return Http::timeout(self::TIMEOUT_SECONDS)
            ->connectTimeout(self::TIMEOUT_SECONDS)
            ->acceptJson()
            ->asJson();
    }

    private function base(string $envKey, string $default): string
    {
        $value = getenv($envKey);
        if ($value === false || $value === '') {
            return $default;
        }

        return rtrim($value, '/');
    }

    private function isDuplicateKey(Throwable $e): bool
    {
        $current = $e;
        while ($current !== null) {
            if ($current instanceof QueryException) {
                return ($current->errorInfo[0] ?? '') === '23000';
            }
            $current = $current->getPrevious();
        }

        return false;
    }
}
