<?php

declare(strict_types=1);

use App\Http\Controllers\SlotController;
use Illuminate\Support\Facades\Route;

Route::get('/internal/slots/reserved', [SlotController::class, 'reserved']);
Route::post('/internal/slots/{id}/reserve', [SlotController::class, 'reserve']);
Route::post('/internal/slots/{id}/release', [SlotController::class, 'release']);
