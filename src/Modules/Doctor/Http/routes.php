<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Src\Modules\Doctor\Http\ScheduleController;

Route::middleware(['api', 'jwt'])->prefix('api/v1')->group(function (): void {
    Route::get('/doctors/schedules', [ScheduleController::class, 'index']);
});
