<?php

declare(strict_types=1);

namespace Src\Modules\Notification;

use Illuminate\Support\ServiceProvider;
use Src\Modules\Notification\Application\SendAppointmentNotification;
use Src\Modules\Notification\Contracts\AppointmentNotifier;
use Src\Modules\Notification\Domain\NotificationRepository;
use Src\Modules\Notification\Infrastructure\EloquentNotificationRepository;

final class NotificationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(NotificationRepository::class, EloquentNotificationRepository::class);
        $this->app->bind(AppointmentNotifier::class, SendAppointmentNotification::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/migrations');
    }
}
