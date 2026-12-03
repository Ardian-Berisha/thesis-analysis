<?php

declare(strict_types=1);

namespace Src\Modules\Notification\Domain;

interface NotificationRepository
{
    public function create(int $appointmentId, string $message): void;
}
