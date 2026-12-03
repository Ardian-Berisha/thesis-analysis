<?php

declare(strict_types=1);

namespace Src\Modules\Doctor;

use Illuminate\Support\ServiceProvider;
use Src\Modules\Doctor\Contracts\DoctorSlotReservation;
use Src\Modules\Doctor\Domain\ScheduleRepository;
use Src\Modules\Doctor\Infrastructure\EloquentSlotRepository;

final class DoctorServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ScheduleRepository::class, EloquentSlotRepository::class);
        $this->app->bind(DoctorSlotReservation::class, EloquentSlotRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/migrations');
        $this->loadRoutesFrom(__DIR__.'/Http/routes.php');
    }
}
