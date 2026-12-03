<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\NotificationRecord;

final class NotificationRepository
{
    public function create(int $appointmentId, string $message): void
    {
        $notification = new NotificationRecord();
        $notification->appointment_id = $appointmentId;
        $notification->message = $message;
        $notification->save();
    }
}
