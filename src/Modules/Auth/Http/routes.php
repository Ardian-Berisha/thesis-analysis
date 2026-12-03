<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Src\Modules\Auth\Http\AuthController;

Route::middleware('api')->prefix('api/v1')->group(function (): void {
    Route::post('/auth/login', [AuthController::class, 'login']);
});
