<?php

declare(strict_types=1);

use App\Http\Controllers\PatientController;
use Illuminate\Support\Facades\Route;

Route::middleware('jwt')->get('/patients/{id}', [PatientController::class, 'show']);
