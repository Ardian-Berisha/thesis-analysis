<?php

declare(strict_types=1);

namespace Src\Modules\Notification\Application;

use RuntimeException;
use Src\Modules\Notification\Contracts\AppointmentNotifier;
use Src\Modules\Notification\Domain\NotificationRepository;
use Src\Shared\FaultFlags;

final class SendAppointmentNotification implements AppointmentNotifier
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly FaultFlags $faults,
    ) {
    }

    public function send(int $appointmentId): void
    {
        $fault = $this->faults->notification();

        if ($fault === 'exception') {
            throw new RuntimeException('NOTIF_FAULT exception');
        }

        if ($fault === 'slow') {
            sleep(3);
        }

        if ($fault === 'hang') {
            while (true) {
                sleep(1);
            }
        }

        $this->notifications->create($appointmentId, 'Appointment booked');
    }
}
