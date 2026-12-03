<?php

declare(strict_types=1);

use App\Http\Controllers\AppointmentController;
use Illuminate\Support\Facades\Route;

Route::middleware('jwt')->post('/appointments', [AppointmentController::class, 'store']);
