<?php

declare(strict_types=1);

namespace Src\Modules\Notification\Infrastructure;

use Src\Modules\Notification\Domain\NotificationRepository;

final class EloquentNotificationRepository implements NotificationRepository
{
    public function create(int $appointmentId, string $message): void
    {
        $notification = new NotificationModel();
        $notification->appointment_id = $appointmentId;
        $notification->message = $message;
        $notification->save();
    }
}
