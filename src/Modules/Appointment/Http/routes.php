<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Src\Modules\Appointment\Http\AppointmentController;

Route::middleware(['api', 'jwt'])->prefix('api/v1')->group(function (): void {
    Route::post('/appointments', [AppointmentController::class, 'store']);
});
