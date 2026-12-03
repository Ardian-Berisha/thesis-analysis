<?php

declare(strict_types=1);

namespace Src\Modules\Notification\Contracts;

interface AppointmentNotifier
{
    public function send(int $appointmentId): void;
}
