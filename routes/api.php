<?php

declare(strict_types=1);

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware('jwt')->group(function (): void {
        Route::get('/patients/{id}', [PatientController::class, 'show']);
        Route::get('/doctors/schedules', [ScheduleController::class, 'index']);
        Route::post('/appointments', [AppointmentController::class, 'store']);
    });
});
