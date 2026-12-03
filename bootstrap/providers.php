<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use Src\Modules\Appointment\AppointmentServiceProvider;
use Src\Modules\Auth\AuthServiceProvider;
use Src\Modules\Doctor\DoctorServiceProvider;
use Src\Modules\Notification\NotificationServiceProvider;
use Src\Modules\Patient\PatientServiceProvider;

return [
    AppServiceProvider::class,
    AuthServiceProvider::class,
    PatientServiceProvider::class,
    DoctorServiceProvider::class,
    AppointmentServiceProvider::class,
    NotificationServiceProvider::class,
];
