<?php

declare(strict_types=1);

namespace Src\Modules\Appointment;

use Illuminate\Support\ServiceProvider;
use Src\Modules\Appointment\Domain\AppointmentRepository;
use Src\Modules\Appointment\Infrastructure\EloquentAppointmentRepository;

final class AppointmentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AppointmentRepository::class, EloquentAppointmentRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/migrations');
        $this->loadRoutesFrom(__DIR__.'/Http/routes.php');
    }
}
