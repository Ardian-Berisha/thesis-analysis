<?php

declare(strict_types=1);

namespace Src\Modules\Patient;

use Illuminate\Support\ServiceProvider;
use Src\Modules\Patient\Contracts\PatientLookup;
use Src\Modules\Patient\Domain\PatientRepository;
use Src\Modules\Patient\Infrastructure\EloquentPatientRepository;

final class PatientServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PatientRepository::class, EloquentPatientRepository::class);
        $this->app->bind(PatientLookup::class, EloquentPatientRepository::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Infrastructure/migrations');
        $this->loadRoutesFrom(__DIR__.'/Http/routes.php');
    }
}
