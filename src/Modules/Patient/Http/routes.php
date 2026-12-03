<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Src\Modules\Patient\Http\PatientController;

Route::middleware(['api', 'jwt'])->prefix('api/v1')->group(function (): void {
    Route::get('/patients/{id}', [PatientController::class, 'show']);
});
