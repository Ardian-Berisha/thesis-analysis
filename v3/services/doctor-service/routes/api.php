<?php

declare(strict_types=1);

use App\Http\Controllers\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware('jwt')->get('/doctors/schedules', [ScheduleController::class, 'index']);
